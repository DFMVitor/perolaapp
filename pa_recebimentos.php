<?php
require "pa_conexao.php";
require "pa_auth.php";
require "pa_funcoes.php";
exigir_perfil(["admin", "atendente"]);

// Lista os agendamentos efetivados (status Realizado) que ainda não foram recebidos
$prof = $_GET["profissional"] ?? "";

$consulta = "
    SELECT a.ID_Agendamento, a.Data, a.Horario,
           c.Nome AS cliente,
           p.Nome AS profissional,
           GROUP_CONCAT(s.Nome_Servico SEPARATOR ', ') AS servicos,
           SUM(x.Preco) AS valor
    FROM agendamentos a
    JOIN clientes c ON c.ID_Cliente = a.ID_Cliente
    JOIN profissionais p ON p.ID_Profissional = a.ID_Profissional
    JOIN agendamento_servicos x ON x.ID_Agendamento = a.ID_Agendamento
    JOIN servicos s ON s.ID_Servico = x.ID_Servico
    WHERE a.Status = 'realizado'";
$params = [];

if ($prof != "") {
    $consulta .= " AND a.ID_Profissional = ?";
    $params[] = $prof;
}

$consulta .= " GROUP BY a.ID_Agendamento, a.Data, a.Horario, c.Nome, p.Nome ORDER BY a.Data, a.Horario";

$sql = $pdo->prepare($consulta);
$sql->execute($params);
$lista = $sql->fetchAll();

$total = 0;
foreach ($lista as $a) {
    $total = $total + $a["valor"];
}

$profissionais = $pdo->query("SELECT ID_Profissional, Nome FROM profissionais ORDER BY Nome")->fetchAll();

$titulo = "Receber agendamentos";
$pagina = "recebimentos";
require "pa_topo.php";
?>

<h1>Receber agendamentos efetivados</h1>
<p class="sub">Atendimentos já efetivados que ainda não foram recebidos.</p>
<br>

<form action="pa_recebimentos.php" method="get" class="filtros">
  <label>Profissional
    <select name="profissional">
      <option value="">Todos</option>
      <?php foreach ($profissionais as $p) { ?>
        <option value="<?= $p["ID_Profissional"] ?>" <?= $prof == $p["ID_Profissional"] ? "selected" : "" ?>><?= h($p["Nome"]) ?></option>
      <?php } ?>
    </select>
  </label>
  <button type="submit">Consultar</button>
</form>

<div class="tabela">
  <table>
    <tr>
      <th>Data</th>
      <th>Horário</th>
      <th>Cliente</th>
      <th>Serviço(s)</th>
      <th>Profissional</th>
      <th>Valor</th>
      <th>Ação</th>
    </tr>
    <?php foreach ($lista as $a) { ?>
    <tr>
      <td><?= dataBR($a["Data"]) ?></td>
      <td><?= substr($a["Horario"], 0, 5) ?></td>
      <td><?= h($a["cliente"]) ?></td>
      <td><?= h($a["servicos"]) ?></td>
      <td><?= h($a["profissional"]) ?></td>
      <td><?= dinheiro($a["valor"]) ?></td>
      <td><a href="pa_receber.php?id=<?= $a["ID_Agendamento"] ?>" class="botao pequeno">Receber</a></td>
    </tr>
    <?php } ?>
  </table>
</div>

<?php if (count($lista) == 0) { ?>
  <p>Nenhum atendimento efetivado aguardando recebimento.</p>
<?php } else { ?>
  <p>Total a receber: <b><?= dinheiro($total) ?></b></p>
<?php } ?>

<?php require "pa_rodape.php"; ?>
