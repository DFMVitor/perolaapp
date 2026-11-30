<?php
require "pa_conexao.php";
require "pa_auth.php";
require "pa_funcoes.php";
exigir_admin();

$salvo = false;

// 1) SALVAR as taxas
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $sql = $pdo->prepare("UPDATE configuracoes SET valor = ? WHERE chave = ?");
    $sql->execute([$_POST["taxa_debito"], "taxa_debito"]);
    $sql->execute([$_POST["taxa_credito"], "taxa_credito"]);
    $salvo = true;
}

// 2) Busca as taxas atuais
$taxa_debito  = $pdo->query("SELECT valor FROM configuracoes WHERE chave = 'taxa_debito'")->fetchColumn();
$taxa_credito = $pdo->query("SELECT valor FROM configuracoes WHERE chave = 'taxa_credito'")->fetchColumn();

$titulo = "Taxas de cartão";
$pagina = "financeiro";
require "pa_topo.php";
?>

<h1>Taxas de cartão</h1>
<p>Estas taxas são usadas ao receber um atendimento com cartão: a taxa é calculada sobre o valor recebido no cartão (em recebimentos parciais, sobre cada parcela).</p>

<?php if ($salvo) { ?>
  <p class="ok">Taxas salvas!</p>
<?php } ?>

<form action="pa_configuracoes.php" method="post">
  <label>Taxa do cartão de débito (%)
    <input type="number" name="taxa_debito" step="0.01" min="0" max="100" value="<?= h($taxa_debito) ?>" required>
  </label>
  <label>Taxa do cartão de crédito (%)
    <input type="number" name="taxa_credito" step="0.01" min="0" max="100" value="<?= h($taxa_credito) ?>" required>
  </label>

  <div class="botoes">
    <button type="submit">Salvar</button>
    <a href="pa_financeiro.php" class="botao botao-claro">Voltar ao painel</a>
  </div>
</form>

<?php require "pa_rodape.php"; ?>
