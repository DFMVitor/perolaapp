<?php
require "pa_conexao.php";
require "pa_auth.php";
require "pa_funcoes.php";
exigir_perfil(["admin", "atendente", "profissional"]);

$perfil  = $_SESSION["usuario"]["perfil"];
$meu_cpf = $_SESSION["usuario"]["profissional_cpf"] ?? "";

$id = $_POST["id"] ?? ($_GET["id"] ?? 0);

// Busca o agendamento, com o valor total e os nomes dos serviços
$sql = $pdo->prepare("
    SELECT a.Id, a.data, a.horario, a.status, a.profissional_cpf,
           c.Nome AS cliente,
           p.Nome AS profissional,
           (SELECT COALESCE(SUM(x.preco), 0)
            FROM agendamento_servicos x
            WHERE x.agendamento_id = a.Id) AS total,
           (SELECT GROUP_CONCAT(s.Nome SEPARATOR ', ')
            FROM agendamento_servicos x
            JOIN servicos s ON s.Id = x.servico_id
            WHERE x.agendamento_id = a.Id) AS servicos
    FROM agendamentos a
    JOIN clientes c ON c.Cpf = a.cliente_cpf
    JOIN profissionais p ON p.Cpf = a.profissional_cpf
    WHERE a.Id = ?");
$sql->execute([$id]);
$a = $sql->fetch();

// só dá para concluir o que está agendado ou remarcado
$pode = ($a && ($a["status"] == "agendado" || $a["status"] == "remarcado"));

// o profissional só conclui os atendimentos dele
if ($pode && $perfil == "profissional" && $a["profissional_cpf"] != $meu_cpf) {
    $pode = false;
}

$formas = ["dinheiro", "pix", "debito", "credito"];
$taxas = $pdo->query("SELECT chave, valor FROM configuracoes")->fetchAll(PDO::FETCH_KEY_PAIR);
$erro = "";

// CONCLUIR o atendimento
if ($_SERVER["REQUEST_METHOD"] == "POST" && $pode) {
    $forma = $_POST["forma"];

    if (!in_array($forma, $formas)) {
        $erro = "Escolha a forma de pagamento.";
    } else {
        // Taxa de cartão: percentual cadastrado x valor do atendimento
        $taxa = 0;
        if ($forma == "debito" || $forma == "credito") {
            $percentual = $taxas["taxa_" . $forma] ?? 0;
            $taxa = round($a["total"] * $percentual / 100, 2);
        }

        try {
            $pdo->beginTransaction();

            $sql = $pdo->prepare("UPDATE agendamentos SET status = 'concluido', forma_pagamento = ?, taxa_cartao = ? WHERE Id = ? AND status IN ('agendado', 'remarcado')");
            $sql->execute([$forma, $taxa, $a["Id"]]);

            // Se realmente concluiu, cria os lançamentos financeiros
            if ($sql->rowCount() == 1) {
                // conta a receber com o valor do atendimento
                $sql = $pdo->prepare("INSERT INTO contas (tipo, descricao, valor, vencimento) VALUES ('receber', ?, ?, CURDATE())");
                $sql->execute(["Atendimento #" . $a["Id"], $a["total"]]);

                // conta a pagar com a taxa de cartão (só se tiver taxa)
                if ($taxa > 0) {
                    $sql = $pdo->prepare("INSERT INTO contas (tipo, descricao, valor, vencimento) VALUES ('pagar', ?, ?, CURDATE())");
                    $sql->execute(["Taxa de cartão - atendimento #" . $a["Id"], $taxa]);
                }
            }

            $pdo->commit();
            header("Location: pa_agenda.php?data=" . urlencode($a["data"]));
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $erro = "Erro ao concluir o atendimento.";
        }
    }
}

$titulo = "Concluir atendimento";
$pagina = "agenda";
require "pa_topo.php";
?>

<h1>Concluir atendimento</h1>

<?php if (!$pode) { ?>
  <p class="erro">Atendimento não encontrado, já concluído/cancelado ou de outro profissional.</p>
  <p><a href="pa_agenda.php" class="botao botao-claro">Voltar para a agenda</a></p>
<?php } else { ?>

  <p>
    Cliente: <b><?= h($a["cliente"]) ?></b><br>
    Profissional: <b><?= h($a["profissional"]) ?></b><br>
    Data: <b><?= dataBR($a["data"]) ?> às <?= substr($a["horario"], 0, 5) ?></b><br>
    Serviços: <b><?= h($a["servicos"]) ?></b><br>
    Valor do atendimento: <b><?= dinheiro($a["total"]) ?></b>
  </p>

  <?php if ($erro != "") { ?>
    <p class="erro"><?= h($erro) ?></p>
  <?php } ?>

  <form action="pa_concluir.php" method="post">
    <input type="hidden" name="id" value="<?= $a["Id"] ?>">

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
      <button type="submit">Concluir atendimento</button>
      <a href="pa_agenda.php?data=<?= h($a["data"]) ?>" class="botao botao-claro">Cancelar</a>
    </div>
  </form>

<?php } ?>

<?php require "pa_rodape.php"; ?>
