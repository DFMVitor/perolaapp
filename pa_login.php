<?php
require "pa_conexao.php";
require "pa_auth.php";

// Se ainda não existe nenhum usuário, vai criar o primeiro (administrador)
$total = $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
if ($total == 0) {
    header("Location: pa_usuarios.php");
    exit;
}

$erro = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $sql = $pdo->prepare("SELECT * FROM usuarios WHERE Email = ?");
    $sql->execute([$_POST["usuario"]]);
    $u = $sql->fetch();

    // password_verify compara a senha digitada com a senha criptografada do banco
    if ($u && password_verify($_POST["senha"], $u["Senha"])) {
        session_regenerate_id(true);
        $_SESSION["usuario"] = [
            "id"              => $u["ID_Usuario"],
            "nome"            => $u["Nome"],
            "perfil"          => $u["perfil"],
            "profissional_id" => $u["ID_Profissional"],
        ];
        // administrador entra no Dashboard; os outros perfis entram na Agenda
        if ($u["perfil"] == "admin") {
            header("Location: pa_dashboard.php");
        } else {
            header("Location: pa_agenda.php");
        }
        exit;
    } else {
        $erro = "Usuário ou senha incorretos.";
    }
}

$titulo = "Acesso ao sistema";
$pagina = "";
require "pa_topo.php";
?>

<div class="login">
  <img class="logo-login" src="imagens/perola-logo.png" alt="Logo Pérola App">

  <?php if ($erro != "") { ?>
    <p class="erro"><?= h($erro) ?></p>
  <?php } ?>

  <form action="pa_login.php" method="post">
    <label>Usuário
      <input type="email" name="usuario" placeholder="seu e-mail" required>
    </label>
    <label>Senha
      <input type="password" name="senha" required>
    </label>
    <button type="submit">Entrar</button>
  </form>
</div>

<?php require "pa_rodape.php"; ?>
