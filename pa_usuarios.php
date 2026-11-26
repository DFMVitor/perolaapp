<?php
require "pa_conexao.php";
require "pa_auth.php";
require "pa_funcoes.php";

// Se não existe nenhum usuário, esta tela fica aberta para criar o primeiro (que será admin).
// Depois disso, só administrador entra aqui.
$total = $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
$primeiro = ($total == 0);
if (!$primeiro) {
    exigir_admin();
}

$erro = "";
$usuario = ["ID_Usuario" => "", "Nome" => "", "Telefone" => "", "Email" => "",
            "perfil" => "atendente", "ID_Profissional" => ""];

// 1) SALVAR (cadastrar ou alterar)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST["id"];
    $perfil = $primeiro ? "admin" : $_POST["perfil"];

    // só o perfil "profissional" fica ligado a um profissional
    $id_prof = ($perfil == "profissional") ? $_POST["profissional_id"] : "";
    $id_banco = ($id_prof == "") ? null : $id_prof;

    // se der erro, o formulário volta preenchido
    $usuario = ["ID_Usuario" => $id, "Nome" => $_POST["nome"], "Telefone" => $_POST["telefone"],
                "Email" => $_POST["email"], "perfil" => $perfil, "ID_Profissional" => $id_prof];

    if ($perfil == "profissional" && $id_prof == "") {
        $erro = "Escolha o profissional vinculado a este usuário.";
    } elseif ($id == "" && $_POST["senha"] == "") {
        $erro = "Informe a senha do novo usuário.";
    } else {
        try {
            if ($id == "") {
                // cadastro novo: a senha é guardada criptografada
                $hash = password_hash($_POST["senha"], PASSWORD_DEFAULT);
                $sql = $pdo->prepare("INSERT INTO usuarios (Nome, Senha, Telefone, Email, perfil, ID_Profissional) VALUES (?, ?, ?, ?, ?, ?)");
                $sql->execute([$_POST["nome"], $hash, $_POST["telefone"], $_POST["email"], $perfil, $id_banco]);
            } elseif ($_POST["senha"] == "") {
                // alteração sem trocar a senha
                $sql = $pdo->prepare("UPDATE usuarios SET Nome = ?, Telefone = ?, Email = ?, perfil = ?, ID_Profissional = ? WHERE ID_Usuario = ?");
                $sql->execute([$_POST["nome"], $_POST["telefone"], $_POST["email"], $perfil, $id_banco, $id]);
            } else {
                // alteração trocando a senha
                $hash = password_hash($_POST["senha"], PASSWORD_DEFAULT);
                $sql = $pdo->prepare("UPDATE usuarios SET Nome = ?, Senha = ?, Telefone = ?, Email = ?, perfil = ?, ID_Profissional = ? WHERE ID_Usuario = ?");
                $sql->execute([$_POST["nome"], $hash, $_POST["telefone"], $_POST["email"], $perfil, $id_banco, $id]);
            }
            header("Location: pa_usuarios.php");
            exit;
        } catch (PDOException $e) {
            if ($e->errorInfo[1] == 1062) {
                $erro = "Esse e-mail já está cadastrado.";
            } else {
                // mostra o erro verdadeiro do banco para ajudar a achar o problema
                $erro = "Erro no banco de dados: " . $e->getMessage();
            }
        }
    }
}

// 2) ALTERAR: se veio ?id=, busca o usuário para preencher o formulário
if (isset($_GET["id"])) {
    $sql = $pdo->prepare("SELECT * FROM usuarios WHERE ID_Usuario = ?");
    $sql->execute([$_GET["id"]]);
    $achou = $sql->fetch();
    if ($achou) {
        $usuario = $achou;
    }
}

// 3) CONSULTAR
$lista = $pdo->query("
    SELECT u.*, p.Nome AS profissional
    FROM usuarios u
    LEFT JOIN profissionais p ON p.ID_Profissional = u.ID_Profissional
    ORDER BY u.Nome
")->fetchAll();

$profissionais = $pdo->query("SELECT ID_Profissional, Nome FROM profissionais ORDER BY Nome")->fetchAll();

$titulo = "Usuários";
$pagina = "usuarios";
require "pa_topo.php";
?>

<h1>Usuários</h1>

<?php if ($primeiro) { ?>
  <p class="resumo"><b>Nenhum usuário cadastrado ainda.</b> Cadastre o primeiro: ele será o administrador.</p>
<?php } ?>

<h2>Cadastrar / Alterar usuário</h2>

<?php if ($erro != "") { ?>
  <p class="erro"><?= h($erro) ?></p>
<?php } ?>

<form action="pa_usuarios.php" method="post">
  <input type="hidden" name="id" value="<?= h($usuario["ID_Usuario"]) ?>">

  <div class="linha">
    <label>Nome
      <input type="text" name="nome" maxlength="100" value="<?= h($usuario["Nome"]) ?>" required>
    </label>
    <label>E-mail (usado para entrar no sistema)
      <input type="email" name="email" maxlength="100" value="<?= h($usuario["Email"]) ?>" required>
    </label>
  </div>
  <div class="linha">
    <label>Telefone (só números, com DDD)
      <input type="text" name="telefone" pattern="[0-9]{11}" maxlength="11" title="11 números" value="<?= h($usuario["Telefone"]) ?>" required>
    </label>
    <label>Senha <?= $usuario["ID_Usuario"] == "" ? "" : "(deixe em branco para manter a atual)" ?>
      <input type="password" name="senha" <?= $usuario["ID_Usuario"] == "" ? "required" : "" ?>>
    </label>
  </div>
  <?php if (!$primeiro) { ?>
  <div class="linha">
    <label>Perfil
      <select name="perfil">
        <option value="admin" <?= $usuario["perfil"] == "admin" ? "selected" : "" ?>>Administrador</option>
        <option value="atendente" <?= $usuario["perfil"] == "atendente" ? "selected" : "" ?>>Atendente</option>
        <option value="profissional" <?= $usuario["perfil"] == "profissional" ? "selected" : "" ?>>Profissional</option>
      </select>
    </label>
    <label>Profissional vinculado (só para o perfil Profissional)
      <select name="profissional_id">
        <option value="">-- Nenhum --</option>
        <?php foreach ($profissionais as $p) { ?>
          <option value="<?= $p["ID_Profissional"] ?>" <?= $usuario["ID_Profissional"] == $p["ID_Profissional"] ? "selected" : "" ?>><?= h($p["Nome"]) ?></option>
        <?php } ?>
      </select>
    </label>
  </div>
  <?php } ?>

  <div class="botoes">
    <button type="submit">Salvar</button>
    <a href="pa_usuarios.php" class="botao botao-claro">Limpar</a>
  </div>
</form>

<h2>Usuários cadastrados</h2>
<div class="tabela">
  <table>
    <tr>
      <th>Nome</th>
      <th>E-mail</th>
      <th>Perfil</th>
      <th>Profissional vinculado</th>
      <th>Ação</th>
    </tr>
    <?php foreach ($lista as $u) { ?>
    <tr>
      <td><?= h($u["Nome"]) ?></td>
      <td><?= h($u["Email"]) ?></td>
      <td><?= h(nomePerfil($u["perfil"])) ?></td>
      <td><?= $u["profissional"] ? h($u["profissional"]) : "-" ?></td>
      <td><a href="pa_usuarios.php?id=<?= $u["ID_Usuario"] ?>">Alterar</a></td>
    </tr>
    <?php } ?>
  </table>
</div>

<?php require "pa_rodape.php"; ?>
