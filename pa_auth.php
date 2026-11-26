<?php
// Controle de login (usa sessão)
session_start();

// Qualquer usuário logado pode entrar
function exigir_login() {
    if (!isset($_SESSION["usuario"])) {
        header("Location: pa_login.php");
        exit;
    }
}

// Só os perfis da lista podem entrar. Exemplo: exigir_perfil(["admin", "atendente"]);
function exigir_perfil($perfis) {
    exigir_login();
    if (!in_array($_SESSION["usuario"]["perfil"], $perfis)) {
        echo "Acesso negado. Você não tem permissão para esta tela. <a href='pa_agenda.php'>Voltar</a>";
        exit;
    }
}

// Só o administrador pode entrar
function exigir_admin() {
    exigir_perfil(["admin"]);
}
