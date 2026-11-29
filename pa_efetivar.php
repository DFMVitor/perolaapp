<?php
require "pa_conexao.php";
require "pa_auth.php";
require "pa_funcoes.php";
exigir_perfil(["admin", "atendente", "profissional"]);

$perfil  = $_SESSION["usuario"]["perfil"];
$meu_id  = $_SESSION["usuario"]["profissional_id"] ?? "";

// admin e atendente cancelam e efetivam qualquer agendamento; o profissional só efetiva os dele
$pode_gerenciar = ($perfil != "profissional");

// 1) CANCELAR o agendamento ou REGISTRAR A EFETIVAÇÃO (o serviço foi feito = status Realizado)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST["id"];

    if ($_POST["acao"] == "cancelar" && $pode_gerenciar) {
        $sql = $pdo->prepare("UPDATE agendamentos SET Status = 'cancelado' WHERE ID_Agendamento = ? AND Status IN ('agendado', 'remarcado')");
        $sql->execute([$id]);
    }

    if ($_POST["acao"] == "registrar") {
        $consulta = "UPDATE agendamentos SET Status = 'realizado' WHERE ID_Agendamento = ? AND Status IN ('agendado', 'remarcado')";
        $params = [$id];

        // o profissional só registra os serviços dele
        if (!$pode_gerenciar) {
            $consulta .= " AND ID_Profissional = ?";
            $params[] = $meu_id;
        }

        $sql = $pdo->prepare($consulta);
        $sql->execute($params);
    }

    header("Location: pa_efetivar.php?data=" . urlencode($_POST["data"]) . "&profissional=" . urlencode($_POST["profissional"]));
    exit;
}

// 2) CONSULTAR os agendamentos que ainda não foram efetivados nem cancelados
$data = $_GET["data"] ?? date("Y-m-d");
$prof = $_GET["profissional"] ?? "";

$sem_vinculo = false;
if (!$pode_gerenciar) {
    $prof = $meu_id;
    $sem_vinculo = ($meu_id == "");
}

$lista = [];
$efetivados = [];
if (!$sem_vinculo) {
    $consulta = "
        SELECT a.ID_Agendamento, a.Horario, a.Status,
               c.Nome AS cliente,
               p.Nome AS profissional,
               GROUP_CONCAT(s.Nome_Servico SEPARATOR ', ') AS servicos
        FROM agendamentos a
        JOIN clientes c ON c.ID_Cliente = a.ID_Cliente
        JOIN profissionais p ON p.ID_Profissional = a.ID_Profissional
        JOIN agendamento_servicos x ON x.ID_Agendamento = a.ID_Agendamento
        JOIN servicos s ON s.ID_Servico = x.ID_Servico
        WHERE a.Data = ? AND a.Status IN ('agendado', 'remarcado')";
    $params = [$data];

    if ($prof != "") {
        $consulta .= " AND a.ID_Profissional = ?";
        $params[] = $prof;
    }

    $consulta .= " GROUP BY a.ID_Agendamento, a.Horario, a.Status, c.Nome, p.Nome ORDER BY a.Horario";

    $sql = $pdo->prepare($consulta);
    $sql->execute($params);
    $lista = $sql->fetchAll();

    // Agendamentos que já foram efetivados nesta data (Realizado ou Pago)
    $consulta = "
        SELECT a.ID_Agendamento, a.Horario, a.Status,
               c.Nome AS cliente,
               p.Nome AS profissional,
               GROUP_CONCAT(s.Nome_Servico SEPARATOR ', ') AS servicos
        FROM agendamentos a
        JOIN clientes c ON c.ID_Cliente = a.ID_Cliente
        JOIN profissionais p ON p.ID_Profissional = a.ID_Profissional
        JOIN agendamento_servicos x ON x.ID_Agendamento = a.ID_Agendamento
        JOIN servicos s ON s.ID_Servico = x.ID_Servico
        WHERE a.Data = ? AND a.Status IN ('realizado', 'pago')";
    $params = [$data];

    if ($prof != "") {
        $consulta .= " AND a.ID_Profissional = ?";
        $params[] = $prof;
    }

    $consulta .= " GROUP BY a.ID_Agendamento, a.Horario, a.Status, c.Nome, p.Nome ORDER BY a.Horario";

    $sql = $pdo->prepare($consulta);
    $sql->execute($params);
    $efetivados = $sql->fetchAll();
}

$profissionais = $pdo->query("SELECT ID_Profissional, Nome FROM profissionais ORDER BY Nome")->fetchAll();

$titulo = "Efetivar agendamentos";
$pagina = "efetivar";
require "pa_topo.php";
?>

<h1>Efetivar agendamentos</h1>
<p class="sub">Registre a efetivação (o serviço foi feito) ou cancele o agendamento.</p>
<br>

<?php if ($sem_vinculo) { ?>
  <p class="erro">Seu usuário ainda não está vinculado a um profissional. Fale com o administrador.</p>
<?php } else { ?>

<form action="pa_efetivar.php" method="get" class="filtros">
  <label>Data
    <input type="date" name="data" value="<?= h($data) ?>" required>
  </label>

  <?php if ($pode_gerenciar) { ?>
  <label>Profissional
    <select name="profissional">
      <option value="">Todos</option>
      <?php foreach ($profissionais as $p) { ?>
        <option value="<?= $p["ID_Profissional"] ?>" <?= $prof == $p["ID_Profissional"] ? "selected" : "" ?>><?= h($p["Nome"]) ?></option>
      <?php } ?>
    </select>
  </label>
  <?php } ?>

  <button type="submit">Consultar</button>
</form>

<h2>Aguardando efetivação</h2>
<div class="tabela">
  <table>
    <tr>
      <th>Horário</th>
      <th>Cliente</th>
      <th>Serviço(s)</th>
      <th>Profissional</th>
      <th>Status</th>
      <th>Ações</th>
    </tr>
    <?php foreach ($lista as $a) { ?>
    <tr>
      <td><?= substr($a["Horario"], 0, 5) ?></td>
      <td><?= h($a["cliente"]) ?></td>
      <td><?= h($a["servicos"]) ?></td>
      <td><?= h($a["profissional"]) ?></td>
      <td><?= h(nomeStatus($a["Status"])) ?></td>
      <td>
        <form action="pa_efetivar.php" method="post">
          <input type="hidden" name="id" value="<?= $a["ID_Agendamento"] ?>">
          <input type="hidden" name="data" value="<?= h($data) ?>">
          <input type="hidden" name="profissional" value="<?= h($prof) ?>">
          <button type="submit" name="acao" value="registrar" class="pequeno">Registrar efetivação</button>
          <?php if ($pode_gerenciar) { ?>
            <button type="submit" name="acao" value="cancelar" class="pequeno botao-claro">Cancelar</button>
          <?php } ?>
        </form>
      </td>
    </tr>
    <?php } ?>
  </table>
</div>

<?php if (count($lista) == 0) { ?>
  <p>Nenhum agendamento pendente nesta data.</p>
<?php } ?>

<h2>Já efetivados nesta data</h2>
<div class="tabela">
  <table>
    <tr>
      <th>Horário</th>
      <th>Cliente</th>
      <th>Serviço(s)</th>
      <th>Profissional</th>
      <th>Status</th>
    </tr>
    <?php foreach ($efetivados as $e) { ?>
    <tr>
      <td><?= substr($e["Horario"], 0, 5) ?></td>
      <td><?= h($e["cliente"]) ?></td>
      <td><?= h($e["servicos"]) ?></td>
      <td><?= h($e["profissional"]) ?></td>
      <td><?= h(nomeStatus($e["Status"])) ?></td>
    </tr>
    <?php } ?>
  </table>
</div>

<?php if (count($efetivados) == 0) { ?>
  <p>Nenhum agendamento efetivado nesta data.</p>
<?php } ?>

<?php } ?>

<?php require "pa_rodape.php"; ?>
