<?php
// Horário de Brasília (o XAMPP vem com outro horário por padrão)
date_default_timezone_set("America/Sao_Paulo");

// Conexão com o banco perola_app (padrão do XAMPP: usuário root, sem senha)
$pdo = new PDO("mysql:host=localhost;dbname=perola_app;charset=utf8mb4", "root", "");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Função para mostrar texto com segurança na tela
function h($texto) {
    return htmlspecialchars((string) $texto);
}
