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

// só dá para receber o que já foi registrado como Realizado
$pode = ($a && $a["Status"] == "realizado");

$formas = ["dinheiro", "pix", "debito", "credito"];
$taxas = $pdo->query("SELECT chave, valor FROM configuracoes")->fetchAll(PDO::FETCH_KEY_PAIR);
$erro = "";

// RECEBER os serviços
if ($_SERVER["REQUEST_METHOD"] == "POST" && $pode) {
    $forma = $_POST["forma"];

    if (!in_array($forma, $formas)) {
        $erro = "Escolha a forma de pagamento.";
    } else {
        // Taxa de cartão: percentual cadastrado x valor do atendimento
        $taxa = 0;
        if ($forma == "debito" || $forma == "credito") {
            $percentual_taxa = $taxas["taxa_" . $forma] ?? 0;
            $taxa = round($a["total"] * $percentual_taxa / 100, 2);
        }

        // Comissão do profissional: percentual dele x valor dos serviços
        $comissao = round($a["total"] * $a["percentual"] / 100, 2);

        try {
            $pdo->beginTransaction();

            $sql = $pdo->prepare("UPDATE agendamentos SET Status = 'pago', Forma_Pagamento = ?, Taxa_Cartao = ? WHERE ID_Agendamento = ? AND Status = 'realizado'");
            $sql->execute([$forma, $taxa, $a["ID_Agendamento"]]);

            // Se realmente recebeu, gera os lançamentos e a comissão
            if ($sql->rowCount() == 1) {
                // conta a receber com o valor do atendimento
                $sql = $pdo->prepare("INSERT INTO contas (tipo, descricao, valor, vencimento) VALUES ('receber', ?, ?, CURDATE())");
                $sql->execute(["Atendimento #" . $a["ID_Agendamento"], $a["total"]]);

                // conta a pagar com a taxa de cartão (só se tiver taxa)
                if ($taxa > 0) {
                    $sql = $pdo->prepare("INSERT INTO contas (tipo, descricao, valor, vencimento) VALUES ('pagar', ?, ?, CURDATE())");
                    $sql->execute(["Taxa de cartão - atendimento #" . $a["ID_Agendamento"], $taxa]);
                }

                // comissão do profissional (guarda o percentual de hoje)
                $sql = $pdo->prepare("INSERT INTO comissoes (ID_Agendamento, ID_Profissional, Data, Valor_Base, Percentual, Valor) VALUES (?, ?, ?, ?, ?, ?)");
                $sql->execute([$a["ID_Agendamento"], $a["ID_Profissional"], $a["Data"], $a["total"], $a["percentual"], $comissao]);
            }

            $pdo->commit();
            header("Location: pa_recebimentos.php");
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $erro = "Erro ao receber os serviços.";
        }
    }
}

$titulo = "Receber serviços";
$pagina = "recebimentos";
require "pa_topo.php";
?>

<h1>Receber serviços</h1>

<?php if (!$pode) { ?>
  <p class="erro">Atendimento não encontrado ou ainda não registrado como Realizado (ou já recebido).</p>
  <p><a href="pa_recebimentos.php" class="botao botao-claro">Voltar para a lista</a></p>
<?php } else { ?>

  <p>
    Cliente: <b><?= h($a["cliente"]) ?></b><br>
    Profissional: <b><?= h($a["profissional"]) ?></b><br>
    Data: <b><?= dataBR($a["Data"]) ?> às <?= substr($a["Horario"], 0, 5) ?></b><br>
    Serviços: <b><?= h($a["servicos"]) ?></b><br>
    Valor do atendimento: <b><?= dinheiro($a["total"]) ?></b><br>
    Comissão do profissional (<?= number_format($a["percentual"], 2, ",", ".") ?>%):
    <b><?= dinheiro(round($a["total"] * $a["percentual"] / 100, 2)) ?></b>
  </p>

  <?php if ($erro != "") { ?>
    <p class="erro"><?= h($erro) ?></p>
  <?php } ?>

  <form action="pa_receber.php" method="post">
    <input type="hidden" name="id" value="<?= $a["ID_Agendamento"] ?>">

    <label>Forma de pagamento
      <select name="forma" required>
        <option value="">-- Selecione --</option>
        <?php foreach ($formas as $f) { ?>
          <option value="<?= $f ?>"><?= nomeForma($f) ?></option>
        <?php } ?>
      </select>
    </label>

    <p>
      Taxas de cartão cadastradas:
      débito <?= number_format($taxas["taxa_debito"] ?? 0, 2, ",", ".") ?>% ·
      crédito <?= number_format($taxas["taxa_credito"] ?? 0, 2, ",", ".") ?>%
    </p>

    <div class="botoes">
      <button type="submit">Receber serviços</button>
      <a href="pa_recebimentos.php" class="botao botao-claro">Cancelar</a>
    </div>
  </form>

<?php } ?>

<?php require "pa_rodape.php"; ?>
