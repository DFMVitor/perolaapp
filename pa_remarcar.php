<?php
require "pa_conexao.php";
require "pa_auth.php";
require "pa_funcoes.php";
exigir_perfil(["admin", "atendente"]);

$id = $_POST["id"] ?? ($_GET["id"] ?? 0);

// Busca o agendamento (com a duração total dos serviços dele)
$sql = $pdo->prepare("
    SELECT a.ID_Agendamento, a.Data, a.Horario, a.Status, a.ID_Profissional,
           c.Nome AS cliente,
           p.Nome AS profissional,
           (SELECT COALESCE(SUM(s.Duracao_Estimada), 0)
            FROM agendamento_servicos x
            JOIN servicos s ON s.ID_Servico = x.ID_Servico
            WHERE x.ID_Agendamento = a.ID_Agendamento) AS duracao
    FROM agendamentos a
    JOIN clientes c ON c.ID_Cliente = a.ID_Cliente
    JOIN profissionais p ON p.ID_Profissional = a.ID_Profissional
    WHERE a.ID_Agendamento = ?");
$sql->execute([$id]);
$a = $sql->fetch();

// só dá para remarcar o que ainda está agendado ou remarcado
$pode = ($a && ($a["Status"] == "agendado" || $a["Status"] == "remarcado"));

$erro = "";
$horarios = listaHorarios();   // 07:00 às 19:00, de 5 em 5 minutos
$nova_data = $pode ? $a["Data"] : "";
$novo_horario = $pode ? substr($a["Horario"], 0, 5) : "";

// SALVAR a nova data e horário
if ($_SERVER["REQUEST_METHOD"] == "POST" && $pode) {
    $nova_data = $_POST["data"];
    $novo_horario = $_POST["horario"];

    // o próprio agendamento não conta como conflito
    $conflito = acharConflito($pdo, $a["ID_Profissional"], $nova_data, $novo_horario, $a["duracao"], $a["ID_Agendamento"]);

    if (!in_array($novo_horario, $horarios)) {
        $erro = "Escolha um horário entre 07:00 e 19:00, de 5 em 5 minutos.";
    } elseif ($conflito) {
        $erro = "O profissional já tem um atendimento das " . $conflito["inicio"] . " às " . $conflito["fim"] . ". Escolha outro horário.";
    } else {
        $sql = $pdo->prepare("UPDATE agendamentos SET Data = ?, Horario = ?, Status = 'remarcado' WHERE ID_Agendamento = ?");
        $sql->execute([$nova_data, $novo_horario, $a["ID_Agendamento"]]);

        header("Location: pa_agenda.php?data=" . urlencode($nova_data));
        exit;
    }
}

$titulo = "Remarcar agendamento";
$pagina = "agenda";
require "pa_topo.php";
?>

<h1>Remarcar agendamento</h1>

<?php if (!$pode) { ?>
  <p class="erro">Agendamento não encontrado ou já realizado/cancelado.</p>
  <p><a href="pa_agenda.php" class="botao botao-claro">Voltar para a agenda</a></p>
<?php } else { ?>

  <p>
    Cliente: <b><?= h($a["cliente"]) ?></b><br>
    Profissional: <b><?= h($a["profissional"]) ?></b><br>
    Marcado para: <b><?= dataBR($a["Data"]) ?> às <?= substr($a["Horario"], 0, 5) ?></b>
    (duração <?= formatarDuracao($a["duracao"]) ?>)
  </p>

  <?php if ($erro != "") { ?>
    <p class="erro"><?= h($erro) ?></p>
  <?php } ?>

  <form action="pa_remarcar.php" method="post">
    <input type="hidden" name="id" value="<?= $a["ID_Agendamento"] ?>">

    <div class="filtros">
      <label>Nova data
        <input type="date" name="data" value="<?= h($nova_data) ?>" required>
      </label>
      <label>Novo horário (07:00 às 19:00)
        <select name="horario" required>
          <option value="">-- Selecione --</option>
          <?php foreach ($horarios as $hr) { ?>
            <option value="<?= $hr ?>" <?= $novo_horario == $hr ? "selected" : "" ?>><?= $hr ?></option>
          <?php } ?>
        </select>
      </label>
    </div>

    <div class="botoes">
      <button type="submit">Remarcar</button>
      <a href="pa_agenda.php?data=<?= h($a["Data"]) ?>" class="botao botao-claro">Cancelar</a>
    </div>
  </form>

<?php } ?>

<?php require "pa_rodape.php"; ?>
