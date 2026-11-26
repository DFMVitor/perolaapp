<?php
require "pa_conexao.php";
require "pa_auth.php";
require "pa_funcoes.php";
exigir_perfil(["admin", "atendente", "profissional"]);

$perfil  = $_SESSION["usuario"]["perfil"];
$meu_id  = $_SESSION["usuario"]["profissional_id"] ?? "";

// admin e atendente também criam e remarcam; o profissional só consulta a própria agenda
$pode_gerenciar = ($perfil != "profissional");

// Esta tela é só para VER os agendamentos, criar um novo e remarcar.
// Para cancelar ou registrar a efetivação: tela "Efetivar". Para receber: tela "Receber".

$data = $_GET["data"] ?? date("Y-m-d");
$prof = $_GET["profissional"] ?? "";

// o profissional só enxerga a própria agenda
$sem_vinculo = false;
if (!$pode_gerenciar) {
    $prof = $meu_id;
    $sem_vinculo = ($meu_id == "");
}

$lista = [];
if (!$sem_vinculo) {
    $consulta = "
        SELECT a.ID_Agendamento, a.Horario, a.Status, a.Forma_Pagamento,
               c.Nome AS cliente,
               p.Nome AS profissional,
               GROUP_CONCAT(s.Nome_Servico SEPARATOR ', ') AS servicos,
               SUM(s.Duracao_Estimada) AS duracao
        FROM agendamentos a
        JOIN clientes c ON c.ID_Cliente = a.ID_Cliente
        JOIN profissionais p ON p.ID_Profissional = a.ID_Profissional
        JOIN agendamento_servicos x ON x.ID_Agendamento = a.ID_Agendamento
        JOIN servicos s ON s.ID_Servico = x.ID_Servico
        WHERE a.Data = ?";
    $params = [$data];

    if ($prof != "") {
        $consulta .= " AND a.ID_Profissional = ?";
        $params[] = $prof;
    }

    $consulta .= " GROUP BY a.ID_Agendamento, a.Horario, a.Status, a.Forma_Pagamento, c.Nome, p.Nome ORDER BY a.Horario";

    $sql = $pdo->prepare($consulta);
    $sql->execute($params);
    $lista = $sql->fetchAll();
}

$profissionais = $pdo->query("SELECT ID_Profissional, Nome FROM profissionais ORDER BY Nome")->fetchAll();

$titulo = "Agenda";
$pagina = "agenda";
require "pa_topo.php";
?>

<h1>Agenda do dia</h1>

<?php if ($sem_vinculo) { ?>
  <p class="erro">Seu usuário ainda não está vinculado a um profissional. Fale com o administrador.</p>
<?php } else {
    // nome do profissional filtrado (só para sair no papel)
    $nome_filtro = "Todos os profissionais";
    foreach ($profissionais as $p) {
        if ($prof == $p["ID_Profissional"]) {
            $nome_filtro = $p["Nome"];
        }
    }
?>

<p class="so-impressao">
  Pérola App · Espaço Parrô · Agenda de <b><?= dataBR($data) ?></b> · <?= h($nome_filtro) ?> · emitido em <?= date("d/m/Y H:i") ?>
</p>

<form action="pa_agenda.php" method="get" class="filtros">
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
  <!-- Abre a janela de impressão do navegador (nela dá para escolher a impressora ou "Salvar como PDF") -->
  <button type="button" class="botao-claro" onclick="window.print()">Imprimir / Salvar em PDF</button>

  <?php if ($pode_gerenciar) { ?>
    <a href="pa_novo_agendamento.php?data=<?= h($data) ?>" class="botao direita">+ Novo agendamento</a>
  <?php } ?>
</form>

<div class="tabela">
  <table>
    <tr>
      <th>Horário</th>
      <th>Término previsto</th>
      <th>Duração</th>
      <th>Cliente</th>
      <th>Serviço(s)</th>
      <th>Profissional</th>
      <th>Status</th>
      <th>Pagamento</th>
      <?php if ($pode_gerenciar) { ?><th class="nao-imprimir">Ações</th><?php } ?>
    </tr>
    <?php foreach ($lista as $a) { ?>
    <tr>
      <td><?= substr($a["Horario"], 0, 5) ?></td>
      <td><?= horaTermino($a["Horario"], $a["duracao"]) ?></td>
      <td><?= formatarDuracao($a["duracao"]) ?></td>
      <td><?= h($a["cliente"]) ?></td>
      <td><?= h($a["servicos"]) ?></td>
      <td><?= h($a["profissional"]) ?></td>
      <td><?= h(nomeStatus($a["Status"])) ?></td>
      <td><?= h(nomeForma($a["Forma_Pagamento"])) ?></td>
      <?php if ($pode_gerenciar) { ?>
      <td class="nao-imprimir">
        <?php if ($a["Status"] == "agendado" || $a["Status"] == "remarcado") { ?>
          <a href="pa_remarcar.php?id=<?= $a["ID_Agendamento"] ?>" class="botao botao-claro pequeno">Remarcar</a>
        <?php } ?>
      </td>
      <?php } ?>
    </tr>
    <?php } ?>
  </table>
</div>

<?php if (count($lista) == 0) { ?>
  <p>Nenhum agendamento nesta data.</p>
<?php } ?>

<?php } ?>

<?php require "pa_rodape.php"; ?>
