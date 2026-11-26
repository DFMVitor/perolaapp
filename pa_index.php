<?php
// A página inicial depende do perfil: administrador vai para o Dashboard, os outros para a Agenda.
// Quem não está logado é mandado para o login pela própria Agenda.
require "pa_auth.php";

if (isset($_SESSION["usuario"]) && $_SESSION["usuario"]["perfil"] == "admin") {
    header("Location: pa_dashboard.php");
} else {
    header("Location: pa_agenda.php");
}
exit;
