<?php
require "pa_conexao.php";
require "pa_auth.php";
require "pa_funcoes.php";
exigir_perfil(["profissional"]);

$meu_id = $_SESSION["usuario"]["profissional_id"] ?? "";

// Período (padrão: do dia 1 do mês até hoje)
$inicio = $_GET["inicio"] ?? date("Y-m-01");
$fim    = $_GET["fim"] ?? date("Y-m-d");

$detalhes = [];
$aguardando = [];
$repasses = [];

if ($meu_id != "") {
    // Total da comissão no período
    $c = calcularComissao($pdo, $meu_id, $inicio, $fim);

    // Meu percentual atual
    $sql = $pdo->prepare("SELECT Percentual_Comissao FROM profissionais WHERE ID_Profissional = ?");
    $sql->execute([$meu_id]);
    $percentual_atual = $sql->fetchColumn();

    // Comissões já geradas (serviços recebidos), uma por atendimento
    $sql = $pdo->prepare("
        SELECT k.Data, a.Horario, cl.Nome AS cliente,
               GROUP_CONCAT(s.Nome_Servico SEPARATOR ', ') AS servicos,
               k.Valor_Base, k.Percentual, k.Valor
        FROM comissoes k
        JOIN agendamentos a ON a.ID_Agendamento = k.ID_Agendamento
        JOIN clientes cl ON cl.ID_Cliente = a.ID_Cliente
        JOIN agendamento_servicos x ON x.ID_Agendamento = a.ID_Agendamento
        JOIN servicos s ON s.ID_Servico = x.ID_Servico
        WHERE k.ID_Profissional = ? AND k.Data BETWEEN ? AND ?
        GROUP BY k.ID_Comissao, k.Data, a.Horario, cl.Nome, k.Valor_Base, k.Percentual, k.Valor
        ORDER BY k.Data, a.Horario");
    $sql->execute([$meu_id, $inicio, $fim]);
    $detalhes = $sql->fetchAll();

    // Serviços realizados que ainda não foram recebidos (ainda sem comissão)
    $sql = $pdo->prepare("
        SELECT a.Data, a.Horario, cl.Nome AS cliente,
               GROUP_CONCAT(s.Nome_Servico SEPARATOR ', ') AS servicos,
               SUM(x.Preco) AS valor
        FROM agendamentos a
        JOIN clientes cl ON cl.ID_Cliente = a.ID_Cliente
        JOIN agendamento_servicos x ON x.ID_Agendamento = a.ID_Agendamento
        JOIN servicos s ON s.ID_Servico = x.ID_Servico
        WHERE a.ID_Profissional = ? AND a.Status = 'realizado'
        GROUP BY a.ID_Agendamento, a.Data, a.Horario, cl.Nome
        ORDER BY a.Data, a.Horario");
    $sql->execute([$meu_id]);
    $aguardando = $sql->fetchAll();

    // Repasses que já recebi
    $sql = $pdo->prepare("SELECT * FROM repasses WHERE ID_Profissional = ? ORDER BY Id DESC");
    $sql->execute([$meu_id]);
    $repasses = $sql->fetchAll();
}

$titulo = "Minhas comissões";
$pagina = "minhas_comissoes";
require "pa_topo.php";
?>

<h1>Minhas comissões</h1>

<?php if ($meu_id == "") { ?>
  <p class="erro">Seu usuário ainda não está vinculado a um profissional. Fale com o administrador.</p>
<?php } else { ?>

<form action="pa_minhas_comissoes.php" method="get" class="filtros">
  <label>De
    <input type="date" name="inicio" value="<?= h($inicio) ?>" required>
  </label>
  <label>Até
    <input type="date" name="fim" value="<?= h($fim) ?>" required>
  </label>
  <button type="submit">Consultar</button>
</form>

<div class="cartoes">
  <div class="cartao"><span>Serviços recebidos</span><strong><?= dinheiro($c["base"]) ?></strong></div>
  <div class="cartao"><span>Meu percentual atual</span><strong><?= number_format($percentual_atual, 2, ",", ".") ?>%</strong></div>
  <div class="cartao"><span>Minha comissão</span><strong><?= dinheiro($c["comissao"]) ?></strong></div>
</div>

<h2>Comissões geradas</h2>
<div class="tabela">
  <table>
    <tr>
      <th>Data</th>
      <th>Horário</th>
      <th>Cliente</th>
      <th>Serviço(s)</th>
      <th>Valor</th>
      <th>Percentual</th>
      <th>Minha comissão</th>
    </tr>
    <?php foreach ($detalhes as $d) { ?>
    <tr>
      <td><?= dataBR($d["Data"]) ?></td>
      <td><?= substr($d["Horario"], 0, 5) ?></td>
      <td><?= h($d["cliente"]) ?></td>
      <td><?= h($d["servicos"]) ?></td>
      <td><?= dinheiro($d["Valor_Base"]) ?></td>
      <td><?= number_format($d["Percentual"], 2, ",", ".") ?>%</td>
      <td><?= dinheiro($d["Valor"]) ?></td>
    </tr>
    <?php } ?>
  </table>
</div>

<h2>Realizados, aguardando recebimento (ainda sem comissão)</h2>
<div class="tabela">
  <table>
    <tr>
      <th>Data</th>
      <th>Horário</th>
      <th>Cliente</th>
      <th>Serviço(s)</th>
      <th>Valor</th>
    </tr>
    <?php foreach ($aguardando as $g) { ?>
    <tr>
      <td><?= dataBR($g["Data"]) ?></td>
      <td><?= substr($g["Horario"], 0, 5) ?></td>
      <td><?= h($g["cliente"]) ?></td>
      <td><?= h($g["servicos"]) ?></td>
      <td><?= dinheiro($g["valor"]) ?></td>
    </tr>
    <?php } ?>
  </table>
</div>

<h2>Repasses recebidos</h2>
<div class="tabela">
  <table>
    <tr>
      <th>Data do repasse</th>
      <th>Período</th>
      <th>Valor</th>
    </tr>
    <?php foreach ($repasses as $r) { ?>
    <tr>
      <td><?= dataBR($r["data_repasse"]) ?></td>
      <td><?= dataBR($r["data_inicio"]) ?> a <?= dataBR($r["data_fim"]) ?></td>
      <td><?= dinheiro($r["total"]) ?></td>
    </tr>
    <?php } ?>
  </table>
</div>

<?php } ?>

<?php require "pa_rodape.php"; ?>
