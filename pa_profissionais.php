<?php
require "pa_conexao.php";
require "pa_auth.php";
require "pa_funcoes.php";
exigir_admin();

$erro = "";
$prof = ["ID_Profissional" => "", "Nome" => "", "Cargo" => "", "Especialidade" => "",
         "Percentual_Comissao" => "", "Telefone" => ""];

// 1) SALVAR (cadastrar ou alterar)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST["id"];
    $telefone = ouNulo($_POST["telefone"]);   // opcional (vazio vira NULL)

    try {
        if ($id == "") {
            // id vazio = cadastro novo
            $sql = $pdo->prepare("INSERT INTO profissionais (Nome, Cargo, Especialidade, Percentual_Comissao, Telefone) VALUES (?, ?, ?, ?, ?)");
            $sql->execute([$_POST["nome"], $_POST["cargo"], $_POST["especialidade"], $_POST["percentual"], $telefone]);
        } else {
            // id preenchido = alteração
            $sql = $pdo->prepare("UPDATE profissionais SET Nome = ?, Cargo = ?, Especialidade = ?, Percentual_Comissao = ?, Telefone = ? WHERE ID_Profissional = ?");
            $sql->execute([$_POST["nome"], $_POST["cargo"], $_POST["especialidade"], $_POST["percentual"], $telefone, $id]);
        }
        header("Location: pa_profissionais.php");
        exit;
    } catch (PDOException $e) {
        $erro = "Erro no banco de dados: " . $e->getMessage();
        $prof = ["ID_Profissional" => $id, "Nome" => $_POST["nome"], "Cargo" => $_POST["cargo"],
                 "Especialidade" => $_POST["especialidade"], "Percentual_Comissao" => $_POST["percentual"],
                 "Telefone" => $_POST["telefone"]];
    }
}

// 2) ALTERAR: se veio ?id=, busca o profissional para preencher o formulário
if (isset($_GET["id"])) {
    $sql = $pdo->prepare("SELECT * FROM profissionais WHERE ID_Profissional = ?");
    $sql->execute([$_GET["id"]]);
    $achou = $sql->fetch();
    if ($achou) {
        $prof = $achou;
    }
}

// 3) CONSULTAR: lista os profissionais (busca por nome ou cargo)
$busca = $_GET["busca"] ?? "";
$sql = $pdo->prepare("SELECT * FROM profissionais WHERE Nome LIKE ? OR Cargo LIKE ? ORDER BY Nome");
$sql->execute(["%" . $busca . "%", "%" . $busca . "%"]);
$lista = $sql->fetchAll();

$titulo = "Profissionais";
$pagina = "profissionais";
require "pa_topo.php";
?>

<h1>Profissionais</h1>

<h2>Cadastrar / Alterar profissional</h2>

<?php if ($erro != "") { ?>
  <p class="erro"><?= h($erro) ?></p>
<?php } ?>

<form action="pa_profissionais.php" method="post">
  <input type="hidden" name="id" value="<?= h($prof["ID_Profissional"]) ?>">

  <div class="linha">
    <label>Nome
      <input type="text" name="nome" maxlength="100" value="<?= h($prof["Nome"]) ?>" required>
    </label>
    <label>Cargo
      <input type="text" name="cargo" maxlength="30" value="<?= h($prof["Cargo"]) ?>" required>
    </label>
  </div>
  <div class="linha">
    <label>Especialidade
      <input type="text" name="especialidade" maxlength="30" value="<?= h($prof["Especialidade"]) ?>" required>
    </label>
    <label>Percentual de comissão (%)
      <input type="number" name="percentual" step="0.01" min="0" max="100" value="<?= h($prof["Percentual_Comissao"]) ?>" required>
    </label>
    <label>Telefone (opcional, só números, com DDD)
      <input type="text" name="telefone" pattern="[0-9]{11}" maxlength="11" title="11 números" value="<?= h($prof["Telefone"]) ?>">
    </label>
  </div>
  <div class="botoes">
    <button type="submit">Salvar</button>
    <a href="pa_profissionais.php" class="botao botao-claro">Limpar</a>
  </div>
</form>

<h2>Consultar profissionais</h2>
<form action="pa_profissionais.php" method="get" class="filtros">
  <label>Buscar por nome ou cargo
    <input type="text" name="busca" value="<?= h($busca) ?>">
  </label>
  <button type="submit">Buscar</button>
</form>

<div class="tabela">
  <table>
    <tr>
      <th>Nome</th>
      <th>Cargo</th>
      <th>Especialidade</th>
      <th>Comissão</th>
      <th>Telefone</th>
      <th>Ação</th>
    </tr>
    <?php foreach ($lista as $p) { ?>
    <tr>
      <td><?= h($p["Nome"]) ?></td>
      <td><?= h($p["Cargo"]) ?></td>
      <td><?= h($p["Especialidade"]) ?></td>
      <td><?= number_format($p["Percentual_Comissao"], 2, ",", ".") ?>%</td>
      <td><?= $p["Telefone"] ? h($p["Telefone"]) : "-" ?></td>
      <td><a href="pa_profissionais.php?id=<?= $p["ID_Profissional"] ?>">Alterar</a></td>
    </tr>
    <?php } ?>
  </table>
</div>

<?php require "pa_rodape.php"; ?>
