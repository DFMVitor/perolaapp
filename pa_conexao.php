<?php
// Horário de Brasília
date_default_timezone_set("America/Sao_Paulo");

// Dados de conexão com o banco online no Aiven
$host   = "://aivencloud.com";
$port   = "14851";
$dbname = "defaultdb";
$user   = "avnadmin";
$pass   = "COLE_SUA_SENHA_DO_AIVEN_AQUI";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    // Permite conectar usando o SSL exigido pelo Aiven sem precisar configurar certificado local
    PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false,
];

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $user, $pass, $options);
} catch (PDOException $e) {
    die("Erro ao conectar com o banco de dados online: " . $e->getMessage());
}

// Função para mostrar texto com segurança na tela
function h($texto) {
    return htmlspecialchars((string) $texto);
}
