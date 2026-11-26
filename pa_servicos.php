<?php
require "pa_conexao.php";
require "pa_auth.php";
require "pa_funcoes.php";
exigir_admin();

// 1) SALVAR (cadastrar ou alterar)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST["id"];

    if ($id == "") {
        // id vazio = cadastro novo
        $sql = $pdo->prepare("INSERT INTO servicos (Nome_Servico, Preco, Duracao_Estimada) VALUES (?, ?, ?)");
        $sql->execute([$_POST["nome"], $_POST["preco"], $_POST["duracao"]]);
    } else {
        // id preenchido = alteração
        $sql = $pdo->prepare("UPDATE servicos SET Nome_Servico = ?, Preco = ?, Duracao_Estimada = ? WHERE ID_Servico = ?");
        $sql->execute([$_POST["nome"], $_POST["preco"], $_POST["duracao"], $id]);
    }

    header("Location: pa_servicos.php");
    exit;
}

// 2) ALTERAR: se veio ?id=, busca o serviço para preencher o formulário
$servico = ["ID_Servico" => "", "Nome_Servico" => "", "Preco" => "", "Duracao_Estimada" => ""];
if (isset($_GET["id"])) {
    $sql = $pdo->prepare("SELECT * FROM servicos WHERE ID_Servico = ?");
    $sql->execute([$_GET["id"]]);
    $achou = $sql->fetch();
    if ($achou) {
        $servico = $achou;
    }
}

// 3) CONSULTAR: lista os serviços (com busca por nome)
$busca = $_GET["busca"] ?? "";
$sql = $pdo->prepare("SELECT * FROM servicos WHERE Nome_Servico LIKE ? ORDER BY Nome_Servico");
$sql->execute(["%" . $busca . "%"]);
$lista = $sql->fetchAll();

$titulo = "Serviços";
$pagina = "servicos";
require "pa_topo.php";
?>

<h1>Serviços</h1>

<h2>Cadastrar / Alterar serviço</h2>
<form action="pa_servicos.php" method="post">
  <input type="hidden" name="id" value="<?= h($servico["ID_Servico"]) ?>">

  <div class="linha">
    <label>Nome do serviço
      <input type="text" name="nome" maxlength="100" value="<?= h($servico["Nome_Servico"]) ?>" required>
    </label>
  </div>
  <div class="linha">
    <label>Preço (R$)
      <input type="number" name="preco" step="0.01" min="0" value="<?= h($servico["Preco"]) ?>" required>
    </label>
    <label>Duração estimada (minutos)
      <input type="number" name="duracao" min="1" value="<?= h($servico["Duracao_Estimada"]) ?>" required>
    </label>
  </div>
  <div class="botoes">
    <button type="submit">Salvar</button>
    <a href="pa_servicos.php" class="botao botao-claro">Limpar</a>
  </div>
</form>

<h2>Consultar serviços</h2>
<form action="pa_servicos.php" method="get" class="filtros">
  <label>Buscar por nome
    <input type="text" name="busca" value="<?= h($busca) ?>">
  </label>
  <button type="submit">Buscar</button>
</form>

<div class="tabela">
  <table>
    <tr>
      <th>Nome</th>
      <th>Preço</th>
      <th>Duração</th>
      <th>Ação</th>
    </tr>
    <?php foreach ($lista as $s) { ?>
    <tr>
      <td><?= h($s["Nome_Servico"]) ?></td>
      <td><?= dinheiro($s["Preco"]) ?></td>
      <td><?= formatarDuracao($s["Duracao_Estimada"]) ?></td>
      <td><a href="pa_servicos.php?id=<?= $s["ID_Servico"] ?>">Alterar</a></td>
    </tr>
    <?php } ?>
  </table>
</div>

<?php require "pa_rodape.php"; ?>
