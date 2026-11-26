<?php
require "pa_conexao.php";
require "pa_auth.php";
require "pa_funcoes.php";
exigir_admin();

// Período (padrão: do dia 1 do mês até hoje)
$inicio = $_GET["inicio"] ?? date("Y-m-01");
$fim    = $_GET["fim"] ?? date("Y-m-d");

$profissionais = $pdo->query("SELECT ID_Profissional, Nome, Percentual_Comissao FROM profissionais ORDER BY Nome")->fetchAll();

$titulo = "Comissões";
$pagina = "financeiro";
require "pa_topo.php";
?>

<h1>Comissões</h1>
<p>
  A comissão é gerada quando o serviço é recebido (status <b>Pago</b>) e fica gravada com o
  percentual que o profissional tinha naquele dia.
</p>

<form action="pa_comissoes.php" method="get" class="filtros">
  <label>De
    <input type="date" name="inicio" value="<?= h($inicio) ?>" required>
  </label>
  <label>Até
    <input type="date" name="fim" value="<?= h($fim) ?>" required>
  </label>
  <button type="submit">Calcular</button>
</form>

<p class="so-impressao">
  Pérola App · Espaço Parrô · Período: <b><?= dataBR($inicio) ?></b> a <b><?= dataBR($fim) ?></b> · emitido em <?= date("d/m/Y H:i") ?>
</p>

<p class="nao-imprimir">
  <button type="button" onclick="window.print()">Imprimir / Salvar em PDF</button>
</p>

<div class="tabela">
  <table>
    <tr>
      <th>Profissional</th>
      <th>Serviços recebidos</th>
      <th>Percentual atual</th>
      <th>Comissão</th>
    </tr>
    <?php
    $soma = 0;
    foreach ($profissionais as $p) {
        $c = calcularComissao($pdo, $p["ID_Profissional"], $inicio, $fim);
        $soma = $soma + $c["comissao"];
    ?>
    <tr>
      <td><?= h($p["Nome"]) ?></td>
      <td><?= dinheiro($c["base"]) ?></td>
      <td><?= number_format($p["Percentual_Comissao"], 2, ",", ".") ?>%</td>
      <td><b><?= dinheiro($c["comissao"]) ?></b></td>
    </tr>
    <?php } ?>
    <tr>
      <td colspan="3"><b>Total</b></td>
      <td><b><?= dinheiro($soma) ?></b></td>
    </tr>
  </table>
</div>

<form action="pa_repasses.php" method="post" class="botoes">
  <input type="hidden" name="inicio" value="<?= h($inicio) ?>">
  <input type="hidden" name="fim" value="<?= h($fim) ?>">
  <button type="submit">Gerar repasses deste período</button>
  <a href="pa_financeiro.php" class="botao botao-claro">Voltar ao painel</a>
</form>

<?php require "pa_rodape.php"; ?>
