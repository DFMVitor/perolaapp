<?php
require "pa_conexao.php";
require "pa_auth.php";
require "pa_funcoes.php";
exigir_admin();

$hoje  = date("Y-m-d");
$agora = date("H:i:s");
$mes_inicio = date("Y-m-01");
$mes_fim    = date("Y-m-t");     // último dia do mês

// ---------- Funções de cálculo (usadas só nesta tela) ----------

// Valor dos serviços já recebidos (status Pago) entre duas datas = faturamento
function valorRecebido($pdo, $inicio, $fim) {
    $sql = $pdo->prepare("
        SELECT COALESCE(SUM(x.Preco), 0)
        FROM agendamentos a
        JOIN agendamento_servicos x ON x.ID_Agendamento = a.ID_Agendamento
        WHERE a.Status = 'pago' AND a.Data BETWEEN ? AND ?");
    $sql->execute([$inicio, $fim]);
    return $sql->fetchColumn();
}

// Valor dos serviços que ainda não foram recebidos (agendados, remarcados e realizados)
function valorPrevisto($pdo, $inicio, $fim) {
    $sql = $pdo->prepare("
        SELECT COALESCE(SUM(x.Preco), 0)
        FROM agendamentos a
        JOIN agendamento_servicos x ON x.ID_Agendamento = a.ID_Agendamento
        WHERE a.Status IN ('agendado', 'remarcado', 'realizado') AND a.Data BETWEEN ? AND ?");
    $sql->execute([$inicio, $fim]);
    $previsto = $sql->fetchColumn();

    // desconta o que já foi recebido em parte dos atendimentos realizados
    $sql = $pdo->prepare("
        SELECT COALESCE(SUM(r.Valor), 0)
        FROM recebimentos r
        JOIN agendamentos a ON a.ID_Agendamento = r.ID_Agendamento
        WHERE a.Status = 'realizado' AND a.Data BETWEEN ? AND ?");
    $sql->execute([$inicio, $fim]);
    return $previsto - $sql->fetchColumn();
}

// Despesas: contas a pagar com vencimento entre duas datas
function valorDespesas($pdo, $inicio, $fim) {
    $sql = $pdo->prepare("SELECT COALESCE(SUM(valor), 0) FROM contas WHERE tipo = 'pagar' AND vencimento BETWEEN ? AND ?");
    $sql->execute([$inicio, $fim]);
    return $sql->fetchColumn();
}

// Quantidade de agendamentos (sem os cancelados) entre duas datas
function contarAgendamentos($pdo, $inicio, $fim, $status = "") {
    $consulta = "SELECT COUNT(*) FROM agendamentos WHERE Data BETWEEN ? AND ?";
    $params = [$inicio, $fim];
    if ($status == "") {
        $consulta .= " AND Status <> 'cancelado'";
    } else {
        $consulta .= " AND Status = ?";
        $params[] = $status;
    }
    $sql = $pdo->prepare($consulta);
    $sql->execute($params);
    return $sql->fetchColumn();
}

// ---------- Período escolhido (padrão: este mês) ----------
$periodo = $_GET["periodo"] ?? "mes";

if ($periodo == "hoje") {
    $inicio = $hoje;
    $fim = $hoje;
} elseif ($periodo == "7dias") {
    $inicio = date("Y-m-d", strtotime("-6 days"));
    $fim = $hoje;
} elseif ($periodo == "personalizado") {
    $inicio = $_GET["inicio"] ?? $mes_inicio;
    $fim    = $_GET["fim"] ?? $mes_fim;
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $inicio)) {
        $inicio = $mes_inicio;
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fim)) {
        $fim = $mes_fim;
    }
    if ($inicio > $fim) {
        $troca = $inicio;
        $inicio = $fim;
        $fim = $troca;
    }
} else {
    $periodo = "mes";
    $inicio = $mes_inicio;
    $fim = $mes_fim;
}

// ---------- Cartões fixos (hoje e mês) ----------
$agend_hoje = contarAgendamentos($pdo, $hoje, $hoje);

$sql = $pdo->prepare("SELECT COUNT(*) FROM agendamentos WHERE Data = ? AND Status IN ('agendado', 'remarcado')");
$sql->execute([$hoje]);
$a_atender_hoje = $sql->fetchColumn();

$total_clientes = $pdo->query("SELECT COUNT(*) FROM clientes")->fetchColumn();

$fat_hoje = valorRecebido($pdo, $hoje, $hoje);
$prev_hoje = valorPrevisto($pdo, $hoje, $hoje);
$fat_mes = valorRecebido($pdo, $mes_inicio, $mes_fim);
$prev_mes = valorPrevisto($pdo, $mes_inicio, $mes_fim);

// ---------- Cartões do período escolhido ----------
$atend_periodo = contarAgendamentos($pdo, $inicio, $fim);
$pagos_periodo = contarAgendamentos($pdo, $inicio, $fim, "pago");
$cancelados_periodo = contarAgendamentos($pdo, $inicio, $fim, "cancelado");

// Serviços realizados que ainda não foram recebidos (pendência, de qualquer data)
// (o valor é o saldo: o que falta receber, já descontados os recebimentos parciais)
$sql = $pdo->query("
    SELECT COUNT(*), COALESCE(SUM(t.total - t.recebido), 0)
    FROM (
        SELECT a.ID_Agendamento,
               (SELECT COALESCE(SUM(x.Preco), 0)
                FROM agendamento_servicos x
                WHERE x.ID_Agendamento = a.ID_Agendamento) AS total,
               (SELECT COALESCE(SUM(r.Valor), 0)
                FROM recebimentos r
                WHERE r.ID_Agendamento = a.ID_Agendamento) AS recebido
        FROM agendamentos a
        WHERE a.Status = 'realizado'
    ) t");
$linha = $sql->fetch(PDO::FETCH_NUM);
$aguardando_qtd = $linha[0];
$aguardando_valor = $linha[1];

$recebido_periodo = valorRecebido($pdo, $inicio, $fim);
$despesas_periodo = valorDespesas($pdo, $inicio, $fim);
$resultado_periodo = $recebido_periodo - $despesas_periodo;

// ---------- Próximos atendimentos ----------
$sql = $pdo->prepare("
    SELECT a.ID_Agendamento, a.Data, a.Horario,
           c.Nome AS cliente,
           p.Nome AS profissional,
           GROUP_CONCAT(s.Nome_Servico SEPARATOR ', ') AS servicos
    FROM agendamentos a
    JOIN clientes c ON c.ID_Cliente = a.ID_Cliente
    JOIN profissionais p ON p.ID_Profissional = a.ID_Profissional
    JOIN agendamento_servicos x ON x.ID_Agendamento = a.ID_Agendamento
    JOIN servicos s ON s.ID_Servico = x.ID_Servico
    WHERE a.Status IN ('agendado', 'remarcado')
      AND (a.Data > ? OR (a.Data = ? AND a.Horario >= ?))
    GROUP BY a.ID_Agendamento, a.Data, a.Horario, c.Nome, p.Nome
    ORDER BY a.Data, a.Horario
    LIMIT 6");
$sql->execute([$hoje, $hoje, $agora]);
$proximos = $sql->fetchAll();

// ---------- Serviços mais solicitados no período ----------
$sql = $pdo->prepare("
    SELECT s.Nome_Servico, COUNT(*) AS qtd
    FROM agendamentos a
    JOIN agendamento_servicos x ON x.ID_Agendamento = a.ID_Agendamento
    JOIN servicos s ON s.ID_Servico = x.ID_Servico
    WHERE a.Status <> 'cancelado' AND a.Data BETWEEN ? AND ?
    GROUP BY s.ID_Servico, s.Nome_Servico
    ORDER BY qtd DESC, s.Nome_Servico
    LIMIT 5");
$sql->execute([$inicio, $fim]);
$ranking = $sql->fetchAll();
$maior_qtd = 0;
foreach ($ranking as $r) {
    if ($r["qtd"] > $maior_qtd) {
        $maior_qtd = $r["qtd"];
    }
}

// ---------- Gráfico 1: receitas e despesas dos últimos 6 meses ----------
$meses = [];
$maior_valor = 0;
$base = strtotime($mes_inicio);
for ($i = 5; $i >= 0; $i--) {
    $primeiro = date("Y-m-01", strtotime("-$i months", $base));
    $ultimo = date("Y-m-t", strtotime($primeiro));
    $receita = valorRecebido($pdo, $primeiro, $ultimo);
    $despesa = valorDespesas($pdo, $primeiro, $ultimo);
    $meses[] = [
        "nome"     => substr(nomeMes(date("n", strtotime($primeiro))), 0, 3) . "/" . date("y", strtotime($primeiro)),
        "receita"  => $receita,
        "despesa"  => $despesa,
        "resultado" => $receita - $despesa,
    ];
    $maior_valor = max($maior_valor, $receita, $despesa);
}

// ---------- Gráfico 2: agendamentos por dia nos últimos 30 dias ----------
$dia_inicio = date("Y-m-d", strtotime("-29 days"));
$sql = $pdo->prepare("SELECT Data, COUNT(*) FROM agendamentos WHERE Status <> 'cancelado' AND Data BETWEEN ? AND ? GROUP BY Data");
$sql->execute([$dia_inicio, $hoje]);
$por_data = $sql->fetchAll(PDO::FETCH_KEY_PAIR);

$dias = [];
$maior_dia = 0;
for ($i = 29; $i >= 0; $i--) {
    $d = date("Y-m-d", strtotime("-$i days"));
    $qtd = $por_data[$d] ?? 0;
    $dias[] = ["data" => $d, "qtd" => $qtd, "rotulo" => ($i % 5 == 0) ? date("d/m", strtotime($d)) : ""];
    $maior_dia = max($maior_dia, $qtd);
}

$titulo = "Dashboard";
$pagina = "dashboard";
require "pa_topo.php";
?>

<div class="dash-topo">
  <div>
    <h1>Dashboard</h1>
    <p class="sub">Visão geral da operação do salão.</p>
  </div>

  <div class="dash-acoes nao-imprimir">
    <div class="periodos">
      <a href="pa_dashboard.php?periodo=hoje" class="<?= $periodo == "hoje" ? "ativo" : "" ?>">Hoje</a>
      <a href="pa_dashboard.php?periodo=7dias" class="<?= $periodo == "7dias" ? "ativo" : "" ?>">Últimos 7 dias</a>
      <a href="pa_dashboard.php?periodo=mes" class="<?= $periodo == "mes" ? "ativo" : "" ?>">Este mês</a>
      <a href="pa_dashboard.php?periodo=personalizado" class="<?= $periodo == "personalizado" ? "ativo" : "" ?>">Personalizado</a>
    </div>
    <a href="pa_novo_agendamento.php" class="botao">+ Novo agendamento</a>
  </div>
</div>

<?php if ($periodo == "personalizado") { ?>
<form action="pa_dashboard.php" method="get" class="filtros">
  <input type="hidden" name="periodo" value="personalizado">
  <label>De
    <input type="date" name="inicio" value="<?= h($inicio) ?>" required>
  </label>
  <label>Até
    <input type="date" name="fim" value="<?= h($fim) ?>" required>
  </label>
  <button type="submit">Aplicar</button>
</form>
<?php } ?>

<p class="sub">Período dos agendamentos e dos serviços mais solicitados: <b><?= dataBR($inicio) ?></b> a <b><?= dataBR($fim) ?></b></p>
<br>

<!-- Primeira linha: hoje e mês -->
<div class="grade">
  <div class="kpi">
    <span class="icone">📅</span>
    <span class="rotulo">Agendamentos hoje</span>
    <strong><?= $agend_hoje ?></strong>
    <small><?= $a_atender_hoje ?> ainda a atender</small>
  </div>
  <div class="kpi">
    <span class="icone">👥</span>
    <span class="rotulo">Clientes cadastrados</span>
    <strong><?= $total_clientes ?></strong>
    <small>Total no sistema</small>
  </div>
  <div class="kpi">
    <span class="icone">💰</span>
    <span class="rotulo">Faturamento (hoje)</span>
    <strong><?= dinheiro($fat_hoje) ?></strong>
    <small>Ainda a receber: <?= dinheiro($prev_hoje) ?></small>
  </div>
  <div class="kpi">
    <span class="icone">📈</span>
    <span class="rotulo">Faturamento (mês)</span>
    <strong><?= dinheiro($fat_mes) ?></strong>
    <small>Ainda a receber: <?= dinheiro($prev_mes) ?></small>
  </div>
</div>

<!-- Segunda linha: período escolhido -->
<div class="grade">
  <div class="kpi">
    <span class="icone">✅</span>
    <span class="rotulo">Atendimentos no período</span>
    <strong><?= $atend_periodo ?></strong>
    <small><?= $pagos_periodo ?> já pagos</small>
  </div>
  <div class="kpi">
    <span class="icone">🚫</span>
    <span class="rotulo">Cancelados</span>
    <strong><?= $cancelados_periodo ?></strong>
    <small>No período</small>
  </div>
  <div class="kpi">
    <span class="icone">⏳</span>
    <span class="rotulo">Aguardando recebimento</span>
    <strong><?= $aguardando_qtd ?></strong>
    <small>Realizados, <?= dinheiro($aguardando_valor) ?> a receber</small>
  </div>
  <div class="kpi">
    <span class="icone">🧮</span>
    <span class="rotulo">Resultado do período</span>
    <strong><?= dinheiro($resultado_periodo) ?></strong>
    <small>Recebido <?= dinheiro($recebido_periodo) ?> · Despesas <?= dinheiro($despesas_periodo) ?></small>
  </div>
</div>

<!-- Próximos atendimentos e serviços mais solicitados -->
<div class="duas">
  <div class="painel">
    <div class="painel-topo">
      <h3>Próximos atendimentos</h3>
      <a href="pa_agenda.php" class="nao-imprimir">Ver agenda →</a>
    </div>
    <div class="painel-corpo">
      <?php if (count($proximos) == 0) { ?>
        <div class="vazio">
          <b>Nenhum atendimento futuro</b><br>
          Novos agendamentos aparecem aqui automaticamente.
        </div>
      <?php } else { ?>
        <div class="tabela">
          <table>
            <tr>
              <th>Quando</th>
              <th>Cliente</th>
              <th>Serviço(s)</th>
              <th>Profissional</th>
            </tr>
            <?php foreach ($proximos as $p) { ?>
            <tr>
              <td><?= date("d/m", strtotime($p["Data"])) ?> <?= substr($p["Horario"], 0, 5) ?></td>
              <td><?= h($p["cliente"]) ?></td>
              <td><?= h($p["servicos"]) ?></td>
              <td><?= h($p["profissional"]) ?></td>
            </tr>
            <?php } ?>
          </table>
        </div>
      <?php } ?>
    </div>
  </div>

  <div class="painel">
    <div class="painel-topo">
      <div>
        <h3>Serviços mais solicitados</h3>
        <small>No período selecionado</small>
      </div>
    </div>
    <div class="painel-corpo">
      <?php if (count($ranking) == 0) { ?>
        <p>Sem dados no período.</p>
      <?php } else { ?>
        <?php foreach ($ranking as $r) { ?>
        <div class="rank">
          <div class="linha"><span><?= h($r["Nome_Servico"]) ?></span><b><?= $r["qtd"] ?></b></div>
          <div class="fundo"><div class="preenche" style="width: <?= round($r["qtd"] / $maior_qtd * 100) ?>%"></div></div>
        </div>
        <?php } ?>
      <?php } ?>
    </div>
  </div>
</div>

<!-- Gráficos -->
<div class="duas">
  <div class="painel">
    <div class="painel-topo">
      <div>
        <h3>Receitas, despesas e resultado</h3>
        <small>Últimos 6 meses · receitas = serviços pagos</small>
      </div>
    </div>
    <div class="painel-corpo">
      <p class="legenda"><span class="q"></span>Receitas <span class="q despesa"></span>Despesas</p>
      <div class="grafico">
        <?php foreach ($meses as $m) { ?>
        <div class="coluna">
          <div class="area">
            <div class="barra" style="height: <?= $maior_valor > 0 ? round($m["receita"] / $maior_valor * 100) : 0 ?>%" title="Receitas: <?= dinheiro($m["receita"]) ?>"></div>
            <div class="barra despesa" style="height: <?= $maior_valor > 0 ? round($m["despesa"] / $maior_valor * 100) : 0 ?>%" title="Despesas: <?= dinheiro($m["despesa"]) ?>"></div>
          </div>
          <span class="rot"><?= h($m["nome"]) ?></span>
          <span class="res <?= $m["resultado"] < 0 ? "neg" : "" ?>"><?= dinheiro($m["resultado"]) ?></span>
        </div>
        <?php } ?>
      </div>
    </div>
  </div>

  <div class="painel">
    <div class="painel-topo">
      <div>
        <h3>Agendamentos por dia</h3>
        <small>Últimos 30 dias · sem os cancelados</small>
      </div>
    </div>
    <div class="painel-corpo">
      <p class="legenda">Maior dia: <b><?= $maior_dia ?></b> agendamento(s)</p>
      <div class="grafico">
        <?php foreach ($dias as $d) { ?>
        <div class="coluna">
          <div class="area">
            <div class="barra" style="height: <?= $maior_dia > 0 ? round($d["qtd"] / $maior_dia * 100) : 0 ?>%" title="<?= dataBR($d["data"]) ?>: <?= $d["qtd"] ?>"></div>
          </div>
          <span class="rot"><?= $d["rotulo"] ?></span>
        </div>
        <?php } ?>
      </div>
    </div>
  </div>
</div>

<?php require "pa_rodape.php"; ?>
