<?php
require "pa_conexao.php";
require "pa_auth.php";
require "pa_funcoes.php";
exigir_perfil(["admin", "atendente"]);

// Lista os agendamentos efetivados (status Realizado) que ainda não foram recebidos
$prof = $_GET["profissional"] ?? "";

$consulta = "
    SELECT a.ID_Agendamento, a.Data, a.Horario,
           c.Nome AS cliente,
           p.Nome AS profissional,
           GROUP_CONCAT(s.Nome_Servico SEPARATOR ', ') AS servicos,
           SUM(x.Preco) AS valor,
           (SELECT COALESCE(SUM(r.Valor), 0)
            FROM recebimentos r
            WHERE r.ID_Agendamento = a.ID_Agendamento) AS recebido
    FROM agendamentos a
    JOIN clientes c ON c.ID_Cliente = a.ID_Cliente
    JOIN profissionais p ON p.ID_Profissional = a.ID_Profissional
    JOIN agendamento_servicos x ON x.ID_Agendamento = a.ID_Agendamento
    JOIN servicos s ON s.ID_Servico = x.ID_Servico
    WHERE a.Status = 'realizado'";
$params = [];

if ($prof != "") {
    $consulta .= " AND a.ID_Profissional = ?";
    $params[] = $prof;
}

$consulta .= " GROUP BY a.ID_Agendamento, a.Data, a.Horario, c.Nome, p.Nome ORDER BY a.Data, a.Horario";

$sql = $pdo->prepare($consulta);
$sql->execute($params);
$lista = $sql->fetchAll();

// totais do relatório: valor dos atendimentos, já recebido e saldo (o que falta receber)
$total_valor = 0;
$total_recebido = 0;
foreach ($lista as $a) {
    $total_valor = $total_valor + $a["valor"];
    $total_recebido = $total_recebido + $a["recebido"];
}
$total = $total_valor - $total_recebido;

$profissionais = $pdo->query("SELECT ID_Profissional, Nome FROM profissionais ORDER BY Nome")->fetchAll();

$nome_filtro = "Todos os profissionais";
foreach ($profissionais as $p) {
    if ($prof == $p["ID_Profissional"]) {
        $nome_filtro = $p["Nome"];
    }
}

$titulo = "Receber agendamentos";
$pagina = "recebimentos";
require "pa_topo.php";
?>

<?php cabecalhoImpressao(["Relatório de recebimentos pendentes", $nome_filtro]); ?>

<h1>Receber agendamentos efetivados</h1>
<p class="sub">Atendimentos já efetivados que ainda não foram totalmente recebidos. O recebimento pode ser parcial ou total.</p>
<br>

<form action="pa_recebimentos.php" method="get" class="filtros">
  <label>Profissional
    <select name="profissional">
      <option value="">Todos</option>
      <?php foreach ($profissionais as $p) { ?>
        <option value="<?= $p["ID_Profissional"] ?>" <?= $prof == $p["ID_Profissional"] ? "selected" : "" ?>><?= h($p["Nome"]) ?></option>
      <?php } ?>
    </select>
  </label>
  <button type="submit">Consultar</button>
  <!-- Abre a janela de impressão do navegador (nela dá para escolher a impressora ou "Salvar como PDF") -->
  <button type="button" class="botao-claro" onclick="window.print()">Imprimir / Salvar em PDF</button>
</form>

<?php if (count($lista) > 0) { ?>
<div class="cartoes">
  <div class="cartao"><span>Atendimentos pendentes</span><strong><?= count($lista) ?></strong></div>
  <div class="cartao"><span>Valor dos atendimentos</span><strong><?= dinheiro($total_valor) ?></strong></div>
  <div class="cartao"><span>Já recebido</span><strong><?= dinheiro($total_recebido) ?></strong></div>
  <div class="cartao"><span>Saldo a receber</span><strong><?= dinheiro($total) ?></strong></div>
</div>
<?php } ?>

<div class="tabela">
  <table>
    <tr>
      <th>Data</th>
      <th>Horário</th>
      <th>Cliente</th>
      <th>Serviço(s)</th>
      <th>Profissional</th>
      <th>Valor</th>
      <th>Já recebido</th>
      <th>Saldo</th>
      <th class="nao-imprimir">Ação</th>
    </tr>
    <?php foreach ($lista as $a) { ?>
    <tr>
      <td><?= dataBR($a["Data"]) ?></td>
      <td><?= substr($a["Horario"], 0, 5) ?></td>
      <td><?= h($a["cliente"]) ?></td>
      <td><?= h($a["servicos"]) ?></td>
      <td><?= h($a["profissional"]) ?></td>
      <td><?= dinheiro($a["valor"]) ?></td>
      <td><?= dinheiro($a["recebido"]) ?></td>
      <td><?= dinheiro($a["valor"] - $a["recebido"]) ?></td>
      <td class="nao-imprimir"><a href="pa_receber.php?id=<?= $a["ID_Agendamento"] ?>" class="botao pequeno">Receber</a></td>
    </tr>
    <?php } ?>
    <?php if (count($lista) > 0) { ?>
    <tr>
      <td colspan="5"><b>Total</b></td>
      <td><b><?= dinheiro($total_valor) ?></b></td>
      <td><b><?= dinheiro($total_recebido) ?></b></td>
      <td><b><?= dinheiro($total) ?></b></td>
      <td class="nao-imprimir"></td>
    </tr>
    <?php } ?>
  </table>
</div>

<?php if (count($lista) == 0) { ?>
  <p>Nenhum atendimento efetivado aguardando recebimento.</p>
<?php } ?>

<?php require "pa_rodape.php"; ?>
