<?php
require "pa_conexao.php";
require "pa_auth.php";
require "pa_funcoes.php";
exigir_admin();

// Período (padrão: do dia 1 do mês até hoje)
$inicio = $_GET["inicio"] ?? date("Y-m-01");
$fim    = $_GET["fim"] ?? date("Y-m-d");

// ---- FATURAMENTO: serviços recebidos (pagos) no período ----
$sql = $pdo->prepare("
    SELECT COALESCE(SUM(x.Preco), 0)
    FROM agendamentos a
    JOIN agendamento_servicos x ON x.ID_Agendamento = a.ID_Agendamento
    WHERE a.Status = 'pago' AND a.Data BETWEEN ? AND ?");
$sql->execute([$inicio, $fim]);
$faturamento = $sql->fetchColumn();

// Taxas de cartão cobradas nos atendimentos pagos
$sql = $pdo->prepare("SELECT COALESCE(SUM(Taxa_Cartao), 0) FROM agendamentos WHERE Status = 'pago' AND Data BETWEEN ? AND ?");
$sql->execute([$inicio, $fim]);
$taxas = $sql->fetchColumn();

// ---- COMISSÕES ----
$profissionais = $pdo->query("SELECT ID_Profissional, Nome FROM profissionais ORDER BY Nome")->fetchAll();

$sql = $pdo->prepare("SELECT COALESCE(SUM(total), 0) FROM repasses WHERE data_repasse BETWEEN ? AND ?");
$sql->execute([$inicio, $fim]);
$total_repassado = $sql->fetchColumn();

// ---- CONTAS (pelo vencimento) ----
$sql = $pdo->prepare("
    SELECT tipo, status, COUNT(*) AS quantidade, SUM(valor) AS total
    FROM contas
    WHERE vencimento BETWEEN ? AND ?
    GROUP BY tipo, status
    ORDER BY tipo, status");
$sql->execute([$inicio, $fim]);
$contas = $sql->fetchAll();

$titulo = "Relatórios";
$pagina = "relatorios";
require "pa_topo.php";
?>

<div class="so-impressao cabecalho-impressao">
    <img src="imagens/perola-logo.png" alt="Pérola App">

    <div class="dados-impressao">
        <div class="empresa">Espaço Parrô</div>
        <div>Usuário: <?= h($_SESSION["usuario"]["nome"]) ?></div>
        <div>Emitido em <?= date("d/m/Y H:i") ?></div>
    </div>
</div>

<h1>Relatórios</h1>

<form action="pa_relatorios.php" method="get" class="filtros">
  <label>De
    <input type="date" name="inicio" value="<?= h($inicio) ?>" required>
  </label>
  <label>Até
    <input type="date" name="fim" value="<?= h($fim) ?>" required>
  </label>
  <button type="submit">Gerar</button>
</form>



<p>Período: <b><?= dataBR($inicio) ?></b> a <b><?= dataBR($fim) ?></b></p>

<!-- Abre a janela de impressão do navegador (nela dá para escolher a impressora ou "Salvar como PDF") -->
<p class="nao-imprimir">
  <button type="button" onclick="window.print()">Imprimir / Salvar em PDF</button>
</p>

<h2>Faturamento</h2>
<div class="cartoes">
  <div class="cartao"><span>Serviços recebidos</span><strong><?= dinheiro($faturamento) ?></strong></div>
  <div class="cartao"><span>Taxas de cartão</span><strong><?= dinheiro($taxas) ?></strong></div>
  <div class="cartao"><span>Faturamento líquido</span><strong><?= dinheiro($faturamento - $taxas) ?></strong></div>
</div>

<h2>Comissões</h2>
<div class="tabela">
  <table>
    <tr>
      <th>Profissional</th>
      <th>Serviços recebidos</th>
      <th>Comissão</th>
    </tr>
    <?php
    $soma_comissoes = 0;
    foreach ($profissionais as $p) {
        $c = calcularComissao($pdo, $p["ID_Profissional"], $inicio, $fim);
        $soma_comissoes = $soma_comissoes + $c["comissao"];
    ?>
    <tr>
      <td><?= h($p["Nome"]) ?></td>
      <td><?= dinheiro($c["base"]) ?></td>
      <td><?= dinheiro($c["comissao"]) ?></td>
    </tr>
    <?php } ?>
    <tr>
      <td colspan="2"><b>Total de comissões</b></td>
      <td><b><?= dinheiro($soma_comissoes) ?></b></td>
    </tr>
  </table>
</div>
<p>Repasses registrados no período: <b><?= dinheiro($total_repassado) ?></b></p>

<h2>Contas (por vencimento)</h2>
<div class="tabela">
  <table>
    <tr>
      <th>Tipo</th>
      <th>Situação</th>
      <th>Quantidade</th>
      <th>Total</th>
    </tr>
    <?php foreach ($contas as $c) { ?>
    <tr>
      <td><?= $c["tipo"] == "pagar" ? "A pagar" : "A receber" ?></td>
      <td>
        <?php if ($c["status"] == "aberta") { ?>
          Pendente
        <?php } else { ?>
          <?= $c["tipo"] == "pagar" ? "Pago" : "Recebido" ?>
        <?php } ?>
      </td>
      <td><?= $c["quantidade"] ?></td>
      <td><?= dinheiro($c["total"]) ?></td>
    </tr>
    <?php } ?>
  </table>
</div>

<?php if (count($contas) == 0) { ?>
  <p>Nenhuma conta com vencimento neste período.</p>
<?php } ?>

<?php require "pa_rodape.php"; ?>
