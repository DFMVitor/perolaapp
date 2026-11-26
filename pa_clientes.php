<?php
require "pa_conexao.php";
require "pa_auth.php";
require "pa_funcoes.php";
exigir_perfil(["admin", "atendente"]);

$erro = "";
$cliente = ["ID_Cliente" => "", "Nome" => "", "Telefone" => "", "Email" => "", "Data_Nascimento" => ""];

// 1) SALVAR (cadastrar ou alterar)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST["id"];

    // telefone, e-mail e nascimento são opcionais (vazio vira NULL)
    $telefone   = ouNulo($_POST["telefone"]);
    $email      = ouNulo($_POST["email"]);
    $nascimento = ouNulo($_POST["nascimento"]);

    try {
        if ($id == "") {
            // id vazio = cadastro novo
            $sql = $pdo->prepare("INSERT INTO clientes (Nome, Telefone, Email, Data_Nascimento) VALUES (?, ?, ?, ?)");
            $sql->execute([$_POST["nome"], $telefone, $email, $nascimento]);
        } else {
            // id preenchido = alteração
            $sql = $pdo->prepare("UPDATE clientes SET Nome = ?, Telefone = ?, Email = ?, Data_Nascimento = ? WHERE ID_Cliente = ?");
            $sql->execute([$_POST["nome"], $telefone, $email, $nascimento, $id]);
        }
        header("Location: pa_clientes.php");
        exit;
    } catch (PDOException $e) {
        $erro = "Erro no banco de dados: " . $e->getMessage();
        $cliente = ["ID_Cliente" => $id, "Nome" => $_POST["nome"], "Telefone" => $_POST["telefone"],
                    "Email" => $_POST["email"], "Data_Nascimento" => $_POST["nascimento"]];
    }
}

// 2) ALTERAR: se veio ?id=, busca o cliente para preencher o formulário
if (isset($_GET["id"])) {
    $sql = $pdo->prepare("SELECT * FROM clientes WHERE ID_Cliente = ?");
    $sql->execute([$_GET["id"]]);
    $achou = $sql->fetch();
    if ($achou) {
        $cliente = $achou;
    }
}

// 3) CONSULTAR: lista os clientes (busca por nome)
$busca = $_GET["busca"] ?? "";
$sql = $pdo->prepare("SELECT * FROM clientes WHERE Nome LIKE ? ORDER BY Nome");
$sql->execute(["%" . $busca . "%"]);
$lista = $sql->fetchAll();

$titulo = "Clientes";
$pagina = "clientes";
require "pa_topo.php";
?>

<h1>Clientes</h1>

<h2>Cadastrar / Alterar cliente</h2>

<?php if ($erro != "") { ?>
  <p class="erro"><?= h($erro) ?></p>
<?php } ?>

<form action="pa_clientes.php" method="post">
  <input type="hidden" name="id" value="<?= h($cliente["ID_Cliente"]) ?>">

  <div class="linha">
    <label>Nome
      <input type="text" name="nome" maxlength="100" value="<?= h($cliente["Nome"]) ?>" required>
    </label>
    <label>Telefone (opcional, só números, com DDD)
      <input type="text" name="telefone" pattern="[0-9]{11}" maxlength="11" title="11 números" value="<?= h($cliente["Telefone"]) ?>">
    </label>
  </div>
  <div class="linha">
    <label>E-mail (opcional)
      <input type="email" name="email" maxlength="100" value="<?= h($cliente["Email"]) ?>">
    </label>
    <label>Data de nascimento (opcional)
      <input type="date" name="nascimento" value="<?= h($cliente["Data_Nascimento"]) ?>">
    </label>
  </div>
  <div class="botoes">
    <button type="submit">Salvar</button>
    <a href="pa_clientes.php" class="botao botao-claro">Limpar</a>
  </div>
</form>

<h2>Consultar clientes</h2>
<form action="pa_clientes.php" method="get" class="filtros">
  <label>Buscar por nome
    <input type="text" name="busca" value="<?= h($busca) ?>">
  </label>
  <button type="submit">Buscar</button>
</form>

<div class="tabela">
  <table>
    <tr>
      <th>Nome</th>
      <th>Telefone</th>
      <th>E-mail</th>
      <th>Nascimento</th>
      <th>Ação</th>
    </tr>
    <?php foreach ($lista as $c) { ?>
    <tr>
      <td><?= h($c["Nome"]) ?></td>
      <td><?= $c["Telefone"] ? h($c["Telefone"]) : "-" ?></td>
      <td><?= $c["Email"] ? h($c["Email"]) : "-" ?></td>
      <td><?= $c["Data_Nascimento"] ? dataBR($c["Data_Nascimento"]) : "-" ?></td>
      <td><a href="pa_clientes.php?id=<?= $c["ID_Cliente"] ?>">Alterar</a></td>
    </tr>
    <?php } ?>
  </table>
</div>

<?php require "pa_rodape.php"; ?>
