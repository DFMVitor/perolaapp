<?php
require "pa_conexao.php";
require "pa_auth.php";
require "pa_funcoes.php";
exigir_admin();

$hoje = date("Y-m-d");
$mes_inicio = date("Y-m-01");
$mes_fim    = date("Y-m-t");     // último dia do mês

// ---------- Período escolhido (padrão: este mês) ----------
$periodo = $_GET["periodo"] ?? "mes";

if (isset($_GET["mes"]) && preg_match('/^\d{4}-\d{2}$/', $_GET["mes"])) {
    // vindo de outra tela (ex.: depois de salvar um lançamento): mostra o mês inteiro
    $periodo = "personalizado";
    $_GET["inicio"] = $_GET["mes"] . "-01";
    $_GET["fim"] = date("Y-m-t", strtotime($_GET["inicio"]));
}

if ($periodo == "hoje") {
    $inicio = $hoje;
    $fim = $hoje;
} elseif ($periodo == "7dias") {
    $inicio = date("Y-m-d", strtotime("-6 days"));
    $fim = $hoje;
} elseif ($periodo == "personalizado") {
    $inicio = $_GET["inicio"] ?? $mes_inicio;
    $fim    = $_GET["fim"] ?? $mes_fim;
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $inicio)) {
        $inicio = $mes_inicio;
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fim)) {
        $fim = $mes_fim;
    }
    if ($inicio > $fim) {
        $troca = $inicio;
        $inicio = $fim;
        $fim = $troca;
    }
} else {
    $periodo = "mes";
    $inicio = $mes_inicio;
    $fim = $mes_fim;
}

// 1) MARCAR uma conta como paga (ou recebida)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $sql = $pdo->prepare("UPDATE contas SET status = 'paga', data_pagamento = CURDATE() WHERE Id = ? AND status = 'aberta'");
    $sql->execute([$_POST["id"]]);

    header("Location: pa_financeiro.php?periodo=" . urlencode($_POST["periodo"]) . "&inicio=" . urlencode($_POST["inicio"]) . "&fim=" . urlencode($_POST["fim"]));
    exit;
}

// 2) Valores dos cartões
// Faturamento: valor dos serviços recebidos (pagos) no período
$sql = $pdo->prepare("
    SELECT COALESCE(SUM(x.Preco), 0)
    FROM agendamentos a
    JOIN agendamento_servicos x ON x.ID_Agendamento = a.ID_Agendamento
    WHERE a.Status = 'pago' AND a.Data BETWEEN ? AND ?");
$sql->execute([$inicio, $fim]);
$faturamento = $sql->fetchColumn();

// A receber e a pagar: contas em aberto que vencem no período
$sql = $pdo->prepare("SELECT COALESCE(SUM(valor), 0) FROM contas WHERE tipo = ? AND status = 'aberta' AND vencimento BETWEEN ? AND ?");
$sql->execute(["receber", $inicio, $fim]);
$a_receber = $sql->fetchColumn();

$sql->execute(["pagar", $inicio, $fim]);
$a_pagar = $sql->fetchColumn();

// Comissões: soma das comissões geradas no período
$sql = $pdo->prepare("SELECT COALESCE(SUM(Valor), 0) FROM comissoes WHERE Data BETWEEN ? AND ?");
$sql->execute([$inicio, $fim]);
$comissoes = $sql->fetchColumn();

// 3) Lançamentos do período (pelo vencimento)
$sql = $pdo->prepare("SELECT * FROM contas WHERE vencimento BETWEEN ? AND ? ORDER BY vencimento, Id");
$sql->execute([$inicio, $fim]);
$lista = $sql->fetchAll();

$titulo = "Painel financeiro";
$pagina = "financeiro";
require "pa_topo.php";
?>

<h1>Painel financeiro</h1>
<p class="sub">Período: <b><?= dataBR($inicio) ?></b> a <b><?= dataBR($fim) ?></b></p>

<p class="so-impressao">Pérola App · Espaço Parrô · emitido em <?= date("d/m/Y H:i") ?></p>

<!-- Seletor de período (igual ao do Dashboard) -->
<div class="dash-acoes nao-imprimir" style="margin: 16px 0;">
  <div class="periodos">
    <a href="pa_financeiro.php?periodo=hoje" class="<?= $periodo == "hoje" ? "ativo" : "" ?>">Hoje</a>
    <a href="pa_financeiro.php?periodo=7dias" class="<?= $periodo == "7dias" ? "ativo" : "" ?>">Últimos 7 dias</a>
    <a href="pa_financeiro.php?periodo=mes" class="<?= $periodo == "mes" ? "ativo" : "" ?>">Este mês</a>
    <a href="pa_financeiro.php?periodo=personalizado" class="<?= $periodo == "personalizado" ? "ativo" : "" ?>">Personalizado</a>
  </div>
</div>

<?php if ($periodo == "personalizado") { ?>
<form action="pa_financeiro.php" method="get" class="filtros">
  <input type="hidden" name="periodo" value="personalizado">
  <label>De
    <input type="date" name="inicio" value="<?= h($inicio) ?>" required>
  </label>
  <label>Até
    <input type="date" name="fim" value="<?= h($fim) ?>" required>
  </label>
  <button type="submit">Aplicar</button>
</form>
<?php } ?>

<!-- Botões no topo, ao lado de Imprimir -->
<div class="botoes">
  <!-- Abre a janela de impressão do navegador (nela dá para escolher a impressora ou "Salvar como PDF") -->
  <button type="button" class="botao-claro" onclick="window.print()">Imprimir / Salvar em PDF</button>
  <a href="pa_lancamento.php" class="botao">+ Novo lançamento</a>
  <a href="pa_repasses.php?inicio=<?= $inicio ?>&fim=<?= $fim ?>" class="botao botao-claro">Gerar repasses</a>
  <a href="pa_comissoes.php?inicio=<?= $inicio ?>&fim=<?= $fim ?>" class="botao botao-claro">Ver comissões</a>
  <a href="pa_configuracoes.php" class="botao botao-claro">Taxas de cartão</a>
</div>
<br>

<div class="cartoes">
  <div class="cartao"><span>Faturamento</span><strong><?= dinheiro($faturamento) ?></strong></div>
  <div class="cartao"><span>A receber</span><strong><?= dinheiro($a_receber) ?></strong></div>
  <div class="cartao"><span>A pagar</span><strong><?= dinheiro($a_pagar) ?></strong></div>
  <div class="cartao"><span>Comissões</span><strong><?= dinheiro($comissoes) ?></strong></div>
</div>

<div class="tabela">
  <table>
    <tr>
      <th>Descrição</th>
      <th>Tipo</th>
      <th>Vencimento</th>
      <th>Valor</th>
      <th>Situação</th>
      <th class="nao-imprimir">Ação</th>
    </tr>
    <?php foreach ($lista as $c) { ?>
    <!-- linhas "a receber" ficam com fundo leve; as "a pagar" ficam sem cor -->
    <tr class="<?= $c["tipo"] == "receber" ? "receber" : "" ?>">
      <td><?= h($c["descricao"]) ?></td>
      <td><?= $c["tipo"] == "pagar" ? "A pagar" : "A receber" ?></td>
      <td><?= dataBR($c["vencimento"]) ?></td>
      <td><?= dinheiro($c["valor"]) ?></td>
      <td>
        <?php if ($c["status"] == "aberta") { ?>
          Pendente
        <?php } else { ?>
          <?= $c["tipo"] == "pagar" ? "Pago" : "Recebido" ?> em <?= dataBR($c["data_pagamento"]) ?>
        <?php } ?>
      </td>
      <td class="nao-imprimir">
        <?php if ($c["status"] == "aberta") { ?>
          <form action="pa_financeiro.php" method="post">
            <input type="hidden" name="id" value="<?= $c["Id"] ?>">
            <input type="hidden" name="periodo" value="<?= h($periodo) ?>">
            <input type="hidden" name="inicio" value="<?= h($inicio) ?>">
            <input type="hidden" name="fim" value="<?= h($fim) ?>">
            <button type="submit" class="pequeno"><?= $c["tipo"] == "pagar" ? "Marcar como pago" : "Marcar como recebido" ?></button>
          </form>
        <?php } ?>
      </td>
    </tr>
    <?php } ?>
  </table>
</div>

<?php if (count($lista) == 0) { ?>
  <p>Nenhum lançamento com vencimento neste período.</p>
<?php } ?>

<?php require "pa_rodape.php"; ?>
