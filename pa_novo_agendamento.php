<?php
require "pa_conexao.php";
require "pa_auth.php";
require "pa_funcoes.php";
exigir_perfil(["admin", "atendente"]);

$erro = "";
$resumo = false;     // quadro com o resumo do agendamento
$conflito = false;   // guarda o agendamento que atrapalha, se houver

// O que foi preenchido no formulário (para ele não ficar vazio depois de conferir)
$cliente_id  = $_POST["cliente_id"] ?? "";
$prof_id     = $_POST["profissional_id"] ?? "";
$data        = $_POST["data"] ?? ($_GET["data"] ?? "");
$horario     = $_POST["horario"] ?? "";
$marcados    = $_POST["servicos"] ?? [];
$horarios    = listaHorarios();   // 07:00 às 19:00, de 5 em 5 minutos

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (empty($marcados)) {
        $erro = "Escolha pelo menos um serviço.";
    } elseif (!in_array($horario, $horarios)) {
        $erro = "Escolha um horário entre 07:00 e 19:00, de 5 em 5 minutos.";
    } else {
        // Soma o preço e a duração dos serviços marcados
        $preco_total = 0;
        $duracao_total = 0;
        foreach ($marcados as $servico_id) {
            $sql = $pdo->prepare("SELECT Preco, Duracao_Estimada FROM servicos WHERE ID_Servico = ?");
            $sql->execute([$servico_id]);
            $s = $sql->fetch();
            if ($s) {
                $preco_total = $preco_total + $s["Preco"];
                $duracao_total = $duracao_total + $s["Duracao_Estimada"];
            }
        }

        $resumo = [
            "quantidade" => count($marcados),
            "preco"      => $preco_total,
            "duracao"    => $duracao_total,
            "termino"    => horaTermino($horario, $duracao_total),
        ];

        // O profissional já está ocupado nesse horário?
        $conflito = acharConflito($pdo, $prof_id, $data, $horario, $duracao_total);

        // Botão "Confirmar agendamento"
        if ($_POST["acao"] == "confirmar") {
            if ($conflito) {
                $erro = "O agendamento não foi salvo porque o horário está ocupado.";
            } else {
                try {
                    $pdo->beginTransaction();

                    $sql = $pdo->prepare("INSERT INTO agendamentos (ID_Cliente, ID_Profissional, Data, Horario) VALUES (?, ?, ?, ?)");
                    $sql->execute([$cliente_id, $prof_id, $data, $horario]);
                    $agendamento_id = $pdo->lastInsertId();

                    // Grava cada serviço marcado, guardando o preço de hoje
                    foreach ($marcados as $servico_id) {
                        $sql = $pdo->prepare("INSERT INTO agendamento_servicos (ID_Agendamento, ID_Servico, Preco) SELECT ?, ID_Servico, Preco FROM servicos WHERE ID_Servico = ?");
                        $sql->execute([$agendamento_id, $servico_id]);
                    }

                    $pdo->commit();
                    header("Location: pa_agenda.php?data=" . urlencode($data));
                    exit;
                } catch (PDOException $e) {
                    $pdo->rollBack();
                    $erro = "Erro ao salvar o agendamento.";
                }
            }
        }
    }
}

// Dados para preencher os campos da tela
$clientes      = $pdo->query("SELECT ID_Cliente, Nome FROM clientes ORDER BY Nome")->fetchAll();
$profissionais = $pdo->query("SELECT ID_Profissional, Nome FROM profissionais ORDER BY Nome")->fetchAll();
$servicos      = $pdo->query("SELECT ID_Servico, Nome_Servico, Preco, Duracao_Estimada FROM servicos ORDER BY Nome_Servico")->fetchAll();

$titulo = "Novo agendamento";
$pagina = "agenda";
require "pa_topo.php";
?>

<h1>Novo agendamento</h1>

<?php if ($erro != "") { ?>
  <p class="erro"><?= h($erro) ?></p>
<?php } ?>

<form action="pa_novo_agendamento.php" method="post">

  <label>Cliente
    <select name="cliente_id" required>
      <option value="">-- Selecione --</option>
      <?php foreach ($clientes as $c) { ?>
        <option value="<?= $c["ID_Cliente"] ?>" <?= $cliente_id == $c["ID_Cliente"] ? "selected" : "" ?>><?= h($c["Nome"]) ?></option>
      <?php } ?>
    </select>
  </label>
  <p>Cliente novo? <a href="pa_clientes.php">Cadastrar cliente</a></p>

  <label>Profissional
    <select name="profissional_id" required>
      <option value="">-- Selecione --</option>
      <?php foreach ($profissionais as $p) { ?>
        <option value="<?= $p["ID_Profissional"] ?>" <?= $prof_id == $p["ID_Profissional"] ? "selected" : "" ?>><?= h($p["Nome"]) ?></option>
      <?php } ?>
    </select>
  </label>

  <div class="filtros">
    <label>Data
      <input type="date" name="data" value="<?= h($data) ?>" required>
    </label>
    <label>Horário (07:00 às 19:00)
      <select name="horario" required>
        <option value="">-- Selecione --</option>
        <?php foreach ($horarios as $hr) { ?>
          <option value="<?= $hr ?>" <?= $horario == $hr ? "selected" : "" ?>><?= $hr ?></option>
        <?php } ?>
      </select>
    </label>
  </div>

  <label>Serviços (segure Ctrl para escolher mais de um)
    <select name="servicos[]" multiple size="6" required>
      <?php foreach ($servicos as $s) { ?>
        <option value="<?= $s["ID_Servico"] ?>" <?= in_array($s["ID_Servico"], $marcados) ? "selected" : "" ?>><?= h($s["Nome_Servico"]) ?> (<?= formatarDuracao($s["Duracao_Estimada"]) ?> - <?= dinheiro($s["Preco"]) ?>)</option>
      <?php } ?>
    </select>
  </label>

  <?php if ($resumo) { ?>
  <div class="resumo">
    <p>
      <b>Resumo:</b>
      <?= $resumo["quantidade"] ?> serviço(s) ·
      duração estimada <?= formatarDuracao($resumo["duracao"]) ?> ·
      valor <?= dinheiro($resumo["preco"]) ?> ·
      término previsto <?= $resumo["termino"] ?>
    </p>
    <?php if ($conflito) { ?>
      <p class="erro">✗ Conflito: o profissional já tem um atendimento das <?= $conflito["inicio"] ?> às <?= $conflito["fim"] ?>.</p>
    <?php } else { ?>
      <p class="ok">✓ Horário livre para o profissional.</p>
    <?php } ?>
  </div>
  <?php } ?>

  <div class="botoes">
    <button type="submit" name="acao" value="conferir" class="botao-claro">Conferir resumo e disponibilidade</button>
    <button type="submit" name="acao" value="confirmar">Confirmar agendamento</button>
    <a href="pa_agenda.php" class="botao botao-claro">Cancelar</a>
  </div>
</form>

<?php require "pa_rodape.php"; ?>
