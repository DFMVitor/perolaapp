<?php
// Funções que várias telas usam

function dinheiro($valor) {
    return "R$ " . number_format($valor, 2, ",", ".");
}

function dataBR($data) {
    return date("d/m/Y", strtotime($data));
}

// Campo opcional: se estiver vazio, grava NULL no banco
function ouNulo($valor) {
    $valor = trim($valor);
    return ($valor === "") ? null : $valor;
}

// Mostra minutos de forma amigável: 45 min, 1h, 1h30min
function formatarDuracao($minutos) {
    $minutos = (int) $minutos;
    $h = intdiv($minutos, 60);
    $m = $minutos % 60;
    if ($h == 0) {
        return $m . " min";
    }
    if ($m == 0) {
        return $h . "h";
    }
    return $h . "h" . str_pad($m, 2, "0", STR_PAD_LEFT) . "min";
}

// Horário previsto de término = horário de início + duração (em minutos)
function horaTermino($horario, $minutos) {
    return date("H:i", strtotime($horario) + ((int) $minutos) * 60);
}

// Transforma "13:30" em minutos desde meia-noite (13:30 vira 810)
function minutosDoDia($horario) {
    $partes = explode(":", $horario);
    return $partes[0] * 60 + $partes[1];
}

// Horários permitidos para agendar: das 07:00 às 19:00, de 5 em 5 minutos
function listaHorarios() {
    $lista = [];
    for ($minuto = 7 * 60; $minuto <= 19 * 60; $minuto += 5) {
        $lista[] = sprintf("%02d:%02d", intdiv($minuto, 60), $minuto % 60);
    }
    return $lista;
}

function nomeMes($numero) {
    $meses = ["", "Janeiro", "Fevereiro", "Março", "Abril", "Maio", "Junho",
              "Julho", "Agosto", "Setembro", "Outubro", "Novembro", "Dezembro"];
    return $meses[(int) $numero];
}

function nomeForma($forma) {
    $nomes = [
        "dinheiro" => "Dinheiro",
        "pix"      => "Pix",
        "debito"   => "Cartão de débito",
        "credito"  => "Cartão de crédito",
        "misto"    => "Misto (mais de uma forma)",
    ];
    return $nomes[$forma] ?? "-";
}

function nomeStatus($status) {
    $nomes = [
        "agendado"  => "Agendado",
        "remarcado" => "Remarcado",
        "realizado" => "Realizado",
        "pago"      => "Pago",
        "cancelado" => "Cancelado",
    ];
    return $nomes[$status] ?? $status;
}

function nomePerfil($perfil) {
    $nomes = ["admin" => "Administrador", "atendente" => "Atendente", "profissional" => "Profissional"];
    return $nomes[$perfil] ?? $perfil;
}

// Conflito de horário (RN02): procura um agendamento do mesmo profissional,
// na mesma data, que se sobreponha ao horário novo. Agendamentos cancelados não contam.
// Devolve o agendamento que atrapalha (início e fim) ou false se estiver livre.
// $ignorar_id serve para o remarcar não brigar com ele mesmo.
function acharConflito($pdo, $id_profissional, $data, $horario, $duracao, $ignorar_id = 0) {
    $sql = $pdo->prepare("
        SELECT a.ID_Agendamento, a.Horario, SUM(s.Duracao_Estimada) AS duracao
        FROM agendamentos a
        JOIN agendamento_servicos x ON x.ID_Agendamento = a.ID_Agendamento
        JOIN servicos s ON s.ID_Servico = x.ID_Servico
        WHERE a.ID_Profissional = ?
          AND a.Data = ?
          AND a.Status <> 'cancelado'
          AND a.ID_Agendamento <> ?
        GROUP BY a.ID_Agendamento, a.Horario");
    $sql->execute([$id_profissional, $data, $ignorar_id]);

    $novo_inicio = minutosDoDia($horario);
    $novo_fim = $novo_inicio + $duracao;

    foreach ($sql->fetchAll() as $a) {
        $inicio = minutosDoDia($a["Horario"]);
        $fim = $inicio + $a["duracao"];

        // dois horários se sobrepõem quando um começa antes de o outro terminar
        if ($novo_inicio < $fim && $novo_fim > $inicio) {
            return [
                "inicio" => substr($a["Horario"], 0, 5),
                "fim"    => horaTermino($a["Horario"], $a["duracao"]),
            ];
        }
    }
    return false;
}

// Comissão de um profissional em um período.
// As comissões já ficam gravadas na tabela "comissoes" (geradas quando o serviço é recebido).
function calcularComissao($pdo, $id_profissional, $inicio, $fim) {
    $sql = $pdo->prepare("
        SELECT COALESCE(SUM(Valor_Base), 0), COALESCE(SUM(Valor), 0)
        FROM comissoes
        WHERE ID_Profissional = ? AND Data BETWEEN ? AND ?");
    $sql->execute([$id_profissional, $inicio, $fim]);
    $linha = $sql->fetch(PDO::FETCH_NUM);

    return [
        "base"     => $linha[0],
        "comissao" => $linha[1],
    ];
}

// Quanto já foi recebido de um atendimento (soma dos recebimentos parciais e totais)
function totalRecebido($pdo, $id_agendamento) {
    $sql = $pdo->prepare("SELECT COALESCE(SUM(Valor), 0) FROM recebimentos WHERE ID_Agendamento = ?");
    $sql->execute([$id_agendamento]);
    return round((float) $sql->fetchColumn(), 2);
}

// Cabeçalho que só aparece no papel: logo + dados do relatório (mesmo modelo da tela de Relatórios).
// $linhas = textos extras (período, profissional...). Os textos são protegidos aqui dentro.
function cabecalhoImpressao($linhas = []) {
    echo '<div class="so-impressao cabecalho-impressao">';
    echo '<img src="imagens/perola-logo.png" alt="Pérola App">';
    echo '<div class="dados-impressao">';
    echo '<div class="empresa">Espaço Parrô</div>';
    foreach ($linhas as $linha) {
        echo '<div>' . h($linha) . '</div>';
    }
    echo '<div>Usuário: ' . h($_SESSION["usuario"]["nome"] ?? "") . '</div>';
    echo '<div>Emitido em ' . date("d/m/Y H:i") . '</div>';
    echo '</div></div>';
}

// Descrição de uma conta para mostrar na tela: se for de um atendimento ("Atendimento #5",
// "Taxa de cartão - atendimento #5"), acrescenta o nome do cliente: "Atendimento #5 - Cliente 05".
// Contas lançadas à mão (aluguel, luz...) aparecem do jeito que foram digitadas.
function descricaoConta($pdo, $descricao) {
    return preg_replace_callback('/atendimento #(\d+)/i', function ($m) use ($pdo) {
        $sql = $pdo->prepare("
            SELECT c.Nome
            FROM agendamentos a
            JOIN clientes c ON c.ID_Cliente = a.ID_Cliente
            WHERE a.ID_Agendamento = ?");
        $sql->execute([$m[1]]);
        $nome = $sql->fetchColumn();
        return $nome ? $m[0] . " - " . $nome : $m[0];
    }, $descricao);
}
