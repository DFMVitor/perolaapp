<?php
require "pa_conexao.php";
require "pa_auth.php";
require "pa_funcoes.php";
exigir_admin();

// SALVAR o lançamento (despesa do espaço, por exemplo)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $sql = $pdo->prepare("INSERT INTO contas (tipo, descricao, valor, vencimento) VALUES (?, ?, ?, ?)");
    $sql->execute([$_POST["tipo"], $_POST["descricao"], $_POST["valor"], $_POST["vencimento"]]);

    // volta para o painel, já no mês do vencimento
    header("Location: pa_financeiro.php?mes=" . substr($_POST["vencimento"], 0, 7));
    exit;
}

$titulo = "Novo lançamento";
$pagina = "financeiro";
require "pa_topo.php";
?>

<h1>Novo lançamento</h1>

<form action="pa_lancamento.php" method="post">
  <label>Tipo
    <select name="tipo" required>
      <option value="pagar">A pagar (despesa)</option>
      <option value="receber">A receber</option>
    </select>
  </label>
  <label>Descrição
    <input type="text" name="descricao" maxlength="100" required>
  </label>
  <label>Valor (R$)
    <input type="number" name="valor" step="0.01" min="0.01" required>
  </label>
  <label>Vencimento
    <input type="date" name="vencimento" required>
  </label>

  <div class="botoes">
    <button type="submit">Salvar</button>
    <a href="pa_financeiro.php" class="botao botao-claro">Cancelar</a>
  </div>
</form>

<?php require "pa_rodape.php"; ?>
