<?php
require "pa_conexao.php";
require "pa_auth.php";
require "pa_funcoes.php";
exigir_admin();

// 1) GERAR os repasses do período (um para cada profissional que tem comissão)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $inicio = $_POST["inicio"];
    $fim    = $_POST["fim"];

    if ($inicio > $fim) {
        header("Location: pa_repasses.php?erro=1");
        exit;
    }

    $gerados = 0;
    $ignorados = 0;

    $profissionais = $pdo->query("SELECT ID_Profissional, Nome FROM profissionais ORDER BY Nome")->fetchAll();
    foreach ($profissionais as $p) {

        // Esse profissional já recebeu repasse de um período que se sobrepõe a este?
        $sql = $pdo->prepare("SELECT COUNT(*) FROM repasses WHERE ID_Profissional = ? AND data_inicio <= ? AND data_fim >= ?");
        $sql->execute([$p["ID_Profissional"], $fim, $inicio]);
        $ja_existe = $sql->fetchColumn();

        $c = calcularComissao($pdo, $p["ID_Profissional"], $inicio, $fim);

        // Sem comissão ou já repassado: pula para o próximo
        if ($ja_existe > 0 || $c["comissao"] <= 0) {
            $ignorados++;
            continue;
        }

        try {
            $pdo->beginTransaction();

            // Registra o repasse
            $sql = $pdo->prepare("INSERT INTO repasses (ID_Profissional, data_inicio, data_fim, total, data_repasse) VALUES (?, ?, ?, ?, CURDATE())");
            $sql->execute([$p["ID_Profissional"], $inicio, $fim, $c["comissao"]]);

            // Cria o lançamento financeiro (conta a pagar) ligado ao profissional
            $descricao = "Repasse - " . $p["Nome"] . " (" . dataBR($inicio) . " a " . dataBR($fim) . ")";
            $sql = $pdo->prepare("INSERT INTO contas (tipo, descricao, valor, vencimento, ID_Profissional) VALUES ('pagar', ?, ?, CURDATE(), ?)");
            $sql->execute([$descricao, $c["comissao"], $p["ID_Profissional"]]);

            $pdo->commit();
            $gerados++;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $ignorados++;
        }
    }

    header("Location: pa_repasses.php?gerados=" . $gerados . "&ignorados=" . $ignorados);
    exit;
}

// 2) Período sugerido no formulário
$inicio = $_GET["inicio"] ?? date("Y-m-01");
$fim    = $_GET["fim"] ?? date("Y-m-d");

// 3) CONSULTAR os repasses já registrados
$lista = $pdo->query("
    SELECT r.*, p.Nome AS profissional
    FROM repasses r
    JOIN profissionais p ON p.ID_Profissional = r.ID_Profissional
    ORDER BY r.Id DESC
")->fetchAll();

$titulo = "Repasses de comissão";
$pagina = "financeiro";
require "pa_topo.php";
?>

<h1>Repasses de comissão</h1>

<?php if (isset($_GET["erro"])) { ?>
  <p class="erro">A data inicial não pode ser maior que a final.</p>
<?php } ?>

<?php if (isset($_GET["gerados"])) { ?>
  <p class="ok">
    Repasses gerados: <?= (int) $_GET["gerados"] ?>.
    Ignorados: <?= (int) $_GET["ignorados"] ?> (sem comissão ou período já repassado).
  </p>
<?php } ?>

<p>Cada repasse gerado vira uma conta a pagar no painel financeiro, ligada ao profissional.</p>

<form action="pa_repasses.php" method="post" class="filtros">
  <label>De
    <input type="date" name="inicio" value="<?= h($inicio) ?>" required>
  </label>
  <label>Até
    <input type="date" name="fim" value="<?= h($fim) ?>" required>
  </label>
  <button type="submit">Gerar repasses</button>
  <a href="pa_financeiro.php" class="botao botao-claro">Voltar ao painel</a>
</form>

<h2>Repasses registrados</h2>
<div class="tabela">
  <table>
    <tr>
      <th>Data do repasse</th>
      <th>Profissional</th>
      <th>Período</th>
      <th>Valor</th>
    </tr>
    <?php foreach ($lista as $r) { ?>
    <tr>
      <td><?= dataBR($r["data_repasse"]) ?></td>
      <td><?= h($r["profissional"]) ?></td>
      <td><?= dataBR($r["data_inicio"]) ?> a <?= dataBR($r["data_fim"]) ?></td>
      <td><b><?= dinheiro($r["total"]) ?></b></td>
    </tr>
    <?php } ?>
  </table>
</div>

<?php require "pa_rodape.php"; ?>
