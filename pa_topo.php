<?php
// Cabeçalho + menu lateral que aparece em todas as telas.
// Antes de incluir este arquivo, cada tela define:
//   $titulo = nome da tela (aparece no cabeçalho)
//   $pagina = item do menu que fica marcado

$perfil = $_SESSION["usuario"]["perfil"] ?? "";

// Quais itens do menu cada perfil enxerga: [chave, texto, arquivo]
$menus = [
    "admin" => [
        ["dashboard", "Dashboard", "pa_dashboard.php"],
        ["agenda", "Agenda", "pa_agenda.php"],
        ["efetivar", "Efetivar", "pa_efetivar.php"],
        ["recebimentos", "Receber", "pa_recebimentos.php"],
        ["clientes", "Clientes", "pa_clientes.php"],
        ["profissionais", "Profissionais", "pa_profissionais.php"],
        ["servicos", "Serviços", "pa_servicos.php"],
        ["financeiro", "Financeiro", "pa_financeiro.php"],
        ["relatorios", "Relatórios", "pa_relatorios.php"],
        ["usuarios", "Usuários", "pa_usuarios.php"],
    ],
    "atendente" => [
        ["agenda", "Agenda", "pa_agenda.php"],
        ["efetivar", "Efetivar", "pa_efetivar.php"],
        ["recebimentos", "Receber", "pa_recebimentos.php"],
        ["clientes", "Clientes", "pa_clientes.php"],
    ],
    "profissional" => [
        ["agenda", "Agenda", "pa_agenda.php"],
        ["efetivar", "Efetivar", "pa_efetivar.php"],
        ["minhas_comissoes", "Minhas comissões", "pa_minhas_comissoes.php"],
    ],
];
$itens = $menus[$perfil] ?? [];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($titulo) ?> - Pérola App</title>
  <link rel="stylesheet" href="pa_estilo.css?v=<?= filemtime(__DIR__ . "/pa_estilo.css") ?>">
</head>
<body>
  <div class="topo">
    <span class="logo"><img src="imagens/perola-icone.png" alt="Logo Pérola App"> Pérola App</span>
    <span><?= h($titulo) ?></span>
  </div>

  <div class="corpo">
    <?php if (count($itens) > 0) { ?>
    <nav class="menu">
      <?php foreach ($itens as $item) { ?>
        <a href="<?= $item[2] ?>" class="<?= $pagina == $item[0] ? "ativo" : "" ?>"><?= $item[1] ?></a>
      <?php } ?>
      <div class="usuario">
        <?= h($_SESSION["usuario"]["nome"]) ?><br>
        <a href="pa_logout.php">Sair</a>
      </div>
    </nav>
    <?php } ?>

    <main class="conteudo">
