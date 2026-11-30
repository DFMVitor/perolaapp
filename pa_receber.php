<?php
require "pa_conexao.php";
require "pa_auth.php";
require "pa_funcoes.php";
exigir_perfil(["admin", "atendente"]);

$id = $_POST["id"] ?? ($_GET["id"] ?? 0);

// Busca o agendamento, com o valor total, os nomes dos serviços e o percentual do profissional
$sql = $pdo->prepare("
    SELECT a.ID_Agendamento, a.Data, a.Horario, a.Status, a.ID_Profissional,
           c.Nome AS cliente,
           p.Nome AS profissional,
           p.Percentual_Comissao AS percentual,
           (SELECT COALESCE(SUM(x.Preco), 0)
            FROM agendamento_servicos x
            WHERE x.ID_Agendamento = a.ID_Agendamento) AS total,
           (SELECT GROUP_CONCAT(s.Nome_Servico SEPARATOR ', ')
            FROM agendamento_servicos x
            JOIN servicos s ON s.ID_Servico = x.ID_Servico
            WHERE x.ID_Agendamento = a.ID_Agendamento) AS servicos
    FROM agendamentos a
    JOIN clientes c ON c.ID_Cliente = a.ID_Cliente
    JOIN profissionais p ON p.ID_Profissional = a.ID_Profissional
    WHERE a.ID_Agendamento = ?");
$sql->execute([$id]);
$a = $sql->fetch();

// só dá para receber o que já foi registrado como Realizado (e ainda não foi quitado)
$pode = ($a && $a["Status"] == "realizado");

$formas = ["dinheiro", "pix", "debito", "credito"];
$taxas = $pdo->query("SELECT chave, valor FROM configuracoes")->fetchAll(PDO::FETCH_KEY_PAIR);
$erro = "";

// Quanto já foi recebido e quanto ainda falta
$recebido = 0;
$saldo = 0;
if ($a) {
    $recebido = totalRecebido($pdo, $a["ID_Agendamento"]);
    $saldo = round($a["total"] - $recebido, 2);
}

// RECEBER (parcial ou total)
if ($_SERVER["REQUEST_METHOD"] == "POST" && $pode) {
    $forma = $_POST["forma"] ?? "";
    $valor_texto = str_replace(",", ".", trim($_POST["valor"] ?? ""));
    $valor = 0;

    // Dados obrigatórios: forma de pagamento e valor (maior que zero e no máximo o saldo)
    if (!in_array($forma, $formas)) {
        $erro = "Escolha a forma de pagamento.";
    } elseif ($valor_texto === "" || !is_numeric($valor_texto)) {
        $erro = "Informe o valor recebido.";
    } else {
        $valor = round((float) $valor_texto, 2);
        if ($valor <= 0) {
            $erro = "O valor recebido deve ser maior que zero.";
        } elseif ($valor > $saldo) {
            $erro = "O valor recebido (" . dinheiro($valor) . ") é maior que o saldo restante (" . dinheiro($saldo) . ").";
        }
    }

    if ($erro == "") {
        // Taxa de cartão: percentual cadastrado x valor recebido neste pagamento
        $taxa = 0;
        if ($forma == "debito" || $forma == "credito") {
            $percentual_taxa = $taxas["taxa_" . $forma] ?? 0;
            $taxa = round($valor * $percentual_taxa / 100, 2);
        }

        try {
            $pdo->beginTransaction();

            // Trava o atendimento e confere de novo (duas pessoas recebendo ao mesmo tempo)
            $sql = $pdo->prepare("SELECT Status FROM agendamentos WHERE ID_Agendamento = ? FOR UPDATE");
            $sql->execute([$a["ID_Agendamento"]]);
            if ($sql->fetchColumn() != "realizado") {
                throw new Exception("Este atendimento já foi recebido por completo.");
            }

            $saldo_atual = round($a["total"] - totalRecebido($pdo, $a["ID_Agendamento"]), 2);
            if ($valor > $saldo_atual) {
                throw new Exception("O saldo restante mudou para " . dinheiro($saldo_atual) . ". Confira o valor e tente de novo.");
            }

            // Grava o recebimento
            $sql = $pdo->prepare("INSERT INTO recebimentos (ID_Agendamento, Data_Recebimento, Valor, Forma_Pagamento, Taxa_Cartao, ID_Usuario) VALUES (?, CURDATE(), ?, ?, ?, ?)");
            $sql->execute([$a["ID_Agendamento"], $valor, $forma, $taxa, $_SESSION["usuario"]["id"] ?? null]);

            // A ordem está quitada quando a soma dos recebimentos atinge o valor total
            $quitado = (round($saldo_atual - $valor, 2) <= 0);
            $primeiro = ($recebido == 0);

            if ($quitado && $primeiro) {
                $descricao = "Atendimento #" . $a["ID_Agendamento"];
            } elseif ($quitado) {
                $descricao = "Atendimento #" . $a["ID_Agendamento"] . " - recebimento final";
            } else {
                $descricao = "Atendimento #" . $a["ID_Agendamento"] . " - recebimento parcial";
            }

            // conta a receber com o valor recebido agora
            $sql = $pdo->prepare("INSERT INTO contas (tipo, descricao, valor, vencimento) VALUES ('receber', ?, ?, CURDATE())");
            $sql->execute([$descricao, $valor]);

            // conta a pagar com a taxa de cartão (só se tiver taxa)
            if ($taxa > 0) {
                $sql = $pdo->prepare("INSERT INTO contas (tipo, descricao, valor, vencimento) VALUES ('pagar', ?, ?, CURDATE())");
                $sql->execute(["Taxa de cartão - atendimento #" . $a["ID_Agendamento"], $taxa]);
            }

            if ($quitado) {
                // resumo dos recebimentos: formas usadas e total de taxas
                $sql = $pdo->prepare("SELECT COUNT(DISTINCT Forma_Pagamento), MIN(Forma_Pagamento), COALESCE(SUM(Taxa_Cartao), 0) FROM recebimentos WHERE ID_Agendamento = ?");
                $sql->execute([$a["ID_Agendamento"]]);
                $resumo = $sql->fetch(PDO::FETCH_NUM);
                $forma_final = ($resumo[0] == 1) ? $resumo[1] : "misto";

                $sql = $pdo->prepare("UPDATE agendamentos SET Status = 'pago', Forma_Pagamento = ?, Taxa_Cartao = ? WHERE ID_Agendamento = ? AND Status = 'realizado'");
                $sql->execute([$forma_final, $resumo[2], $a["ID_Agendamento"]]);

                // Comissão do profissional: percentual dele x valor total dos serviços (gerada na quitação)
                if ($sql->rowCount() == 1) {
                    $comissao = round($a["total"] * $a["percentual"] / 100, 2);
                    $sql = $pdo->prepare("INSERT INTO comissoes (ID_Agendamento, ID_Profissional, Data, Valor_Base, Percentual, Valor) VALUES (?, ?, ?, ?, ?, ?)");
                    $sql->execute([$a["ID_Agendamento"], $a["ID_Profissional"], $a["Data"], $a["total"], $a["percentual"], $comissao]);
                }
            }

            $pdo->commit();

            if ($quitado) {
                header("Location: pa_recebimentos.php");
            } else {
                header("Location: pa_receber.php?id=" . urlencode($a["ID_Agendamento"]) . "&ok=parcial");
            }
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $erro = ($e instanceof PDOException) ? "Erro ao registrar o recebimento." : $e->getMessage();
            // atualiza os valores mostrados na tela
            $recebido = totalRecebido($pdo, $a["ID_Agendamento"]);
            $saldo = round($a["total"] - $recebido, 2);
        }
    }
}

// Histórico de recebimentos deste atendimento
$historico = [];
if ($a) {
    $sql = $pdo->prepare("SELECT Data_Recebimento, Valor, Forma_Pagamento, Taxa_Cartao FROM recebimentos WHERE ID_Agendamento = ? ORDER BY ID_Recebimento");
    $sql->execute([$a["ID_Agendamento"]]);
    $historico = $sql->fetchAll();
}

$titulo = "Receber serviços";
$pagina = "recebimentos";
require "pa_topo.php";
?>

<h1>Receber serviços</h1>

<?php if (!$pode) { ?>
  <p class="erro">Atendimento não encontrado ou ainda não registrado como Realizado (ou já recebido por completo).</p>
  <p><a href="pa_recebimentos.php" class="botao botao-claro">Voltar para a lista</a></p>
<?php } else { ?>

  <?php if (($_GET["ok"] ?? "") == "parcial") { ?>
    <p><b>Recebimento parcial registrado.</b> Ainda falta receber <?= dinheiro($saldo) ?>.</p>
  <?php } ?>

  <p>
    Cliente: <b><?= h($a["cliente"]) ?></b><br>
    Profissional: <b><?= h($a["profissional"]) ?></b><br>
    Data: <b><?= dataBR($a["Data"]) ?> às <?= substr($a["Horario"], 0, 5) ?></b><br>
    Serviços: <b><?= h($a["servicos"]) ?></b><br>
    Valor do atendimento: <b><?= dinheiro($a["total"]) ?></b><br>
    Já recebido: <b><?= dinheiro($recebido) ?></b><br>
    Saldo a receber: <b><?= dinheiro($saldo) ?></b><br>
    Comissão do profissional (<?= number_format($a["percentual"], 2, ",", ".") ?>%), gerada quando o atendimento for quitado:
    <b><?= dinheiro(round($a["total"] * $a["percentual"] / 100, 2)) ?></b>
  </p>

  <?php if (count($historico) > 0) { ?>
    <h2>Recebimentos já registrados</h2>
    <div class="tabela">
      <table>
        <tr>
          <th>Data</th>
          <th>Valor</th>
          <th>Forma de pagamento</th>
          <th>Taxa de cartão</th>
        </tr>
        <?php foreach ($historico as $r) { ?>
        <tr>
          <td><?= dataBR($r["Data_Recebimento"]) ?></td>
          <td><?= dinheiro($r["Valor"]) ?></td>
          <td><?= h(nomeForma($r["Forma_Pagamento"])) ?></td>
          <td><?= dinheiro($r["Taxa_Cartao"]) ?></td>
        </tr>
        <?php } ?>
      </table>
    </div>
  <?php } ?>

  <h2>Novo recebimento</h2>

  <?php if ($erro != "") { ?>
    <p class="erro"><?= h($erro) ?></p>
  <?php } ?>

  <form action="pa_receber.php" method="post">
    <input type="hidden" name="id" value="<?= $a["ID_Agendamento"] ?>">

    <label>Valor recebido (R$)
      <input type="number" name="valor" step="0.01" min="0.01" max="<?= number_format($saldo, 2, ".", "") ?>"
             value="<?= h($_POST["valor"] ?? number_format($saldo, 2, ".", "")) ?>" required>
    </label>
    <p>Para receber só uma parte, diminua o valor. O atendimento fica como Pago quando a soma dos recebimentos atingir o valor total.</p>

    <label>Forma de pagamento
      <select name="forma" required>
        <option value="">-- Selecione --</option>
        <?php foreach ($formas as $f) { ?>
          <option value="<?= $f ?>" <?= (($_POST["forma"] ?? "") == $f) ? "selected" : "" ?>><?= nomeForma($f) ?></option>
        <?php } ?>
      </select>
    </label>

    <p>
      Taxas de cartão cadastradas:
      débito <?= number_format($taxas["taxa_debito"] ?? 0, 2, ",", ".") ?>% ·
      crédito <?= number_format($taxas["taxa_credito"] ?? 0, 2, ",", ".") ?>%
    </p>

    <div class="botoes">
      <button type="submit">Registrar recebimento</button>
      <a href="pa_recebimentos.php" class="botao botao-claro">Cancelar</a>
    </div>
  </form>

<?php } ?>

<?php require "pa_rodape.php"; ?>
