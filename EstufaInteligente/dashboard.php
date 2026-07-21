<?php
// ── 1. Segurança e Permissões ──────────────────────────────
session_start();

// Expulsa quem tentar aceder à página sem fazer login
if (!isset($_SESSION['username'])) {
    header("refresh:5;url=index.php");
    die("Acesso Restrito");
}

$is_admin    = ($_SESSION['role'] === 'admin');
$is_operador = ($_SESSION['role'] === 'operador');

// ── 2. Modo de Emergência (Via Web) ────────────────────────
if (!isset($_SESSION['emergencia_start'])) {
    $_SESSION['emergencia_start'] = null;
}

// Se o Admin clicou no botão vermelho gigante da página
if ($is_admin && isset($_POST['emergencia_web'])) {
    $basePath = __DIR__ . '/api/files/';

    // Avisa a rede que há uma emergência
    file_put_contents($basePath . 'emergencia.txt', 'ATIVADA');
    $_SESSION['emergencia_start'] = time();

    // Desliga a Luz Térmica e a Irrigação imediatamente
    foreach (['luzTermica', 'irrigacao'] as $atuador) {
        $path = $basePath . "atuador_{$atuador}/";
        $hora = date('d/m/Y H:i:s');

        if (!is_dir($path))          mkdir($path, 0755, true);
        if (!is_dir($path . 'log/')) mkdir($path . 'log/', 0755, true);

        file_put_contents($path . 'estado.txt', 'desligado');
        file_put_contents($path . 'hora.txt',   $hora);
        file_put_contents($path . 'log.txt', "[{$hora}] desligado (emergência web)\n", FILE_APPEND);
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Desativa a emergência da Web automaticamente após 30 segundos
if ($_SESSION['emergencia_start'] !== null && (time() - $_SESSION['emergencia_start']) > 30) {
    file_put_contents(__DIR__ . '/api/files/emergencia.txt', 'INATIVA');
    $_SESSION['emergencia_start'] = null;
}

// ── 3. Controlo Manual de Atuadores (Switches) ─────────────
// Recebe a ordem quando o Admin/Operador clica num interruptor ON/OFF
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['atuador'])) {
    // Blindagem: Sanitização rigorosa contra Path Traversal
    $atuador_seguro = basename($_POST['atuador']);
    $estado  = isset($_POST['estado_' . $atuador_seguro]) ? 'ligado' : 'desligado';
    $hora    = date('d/m/Y H:i:s');
    $path    = __DIR__ . "/api/files/atuador_{$atuador_seguro}/";

    // Blindagem: Criação de pastas com permissões seguras
    if (!is_dir($path))          mkdir($path, 0755, true);
    if (!is_dir($path . 'log/')) mkdir($path . 'log/', 0755, true);

    file_put_contents($path . 'estado.txt', $estado);
    file_put_contents($path . 'hora.txt',   $hora);
    file_put_contents($path . 'log.txt', "[{$hora}] {$estado} (manual)\n", FILE_APPEND);

    // Volta à zona dos atuadores sem recarregar a página no topo
    header("Location: " . $_SERVER['PHP_SELF'] . "#atuadores");
    exit;
}

// ── 4. Funções Base (Leitura e Escrita) ────────────────────
function lerSensor(string $nome): array {
    $nome_seguro = basename($nome);
    $path = __DIR__ . "/api/files/sensor_{$nome_seguro}/";
    return [
        'valor' => file_exists($path . 'valor.txt') ? trim(file_get_contents($path . 'valor.txt')) : 'N/A',
        'hora'  => file_exists($path . 'hora.txt')  ? trim(file_get_contents($path . 'hora.txt'))  : '--/--/---- --:--',
    ];
}

function lerAtuador(string $nome): array {
    $nome_seguro = basename($nome);
    $path = __DIR__ . "/api/files/atuador_{$nome_seguro}/";
    return [
        'estado' => file_exists($path . 'estado.txt') ? trim(file_get_contents($path . 'estado.txt')) : 'desligado',
        'hora'   => file_exists($path . 'hora.txt')   ? trim(file_get_contents($path . 'hora.txt'))   : date('d/m/Y H:i:s'),
    ];
}

// Usado pelas regras automáticas para forçar um atuador a ligar
function ligarAtuador(string $nome, string $motivo): void {
    $nome_seguro = basename($nome);
    $path = __DIR__ . "/api/files/atuador_{$nome_seguro}/";
    $hora = date('d/m/Y H:i:s');

    if (!is_dir($path))          mkdir($path, 0755, true);
    if (!is_dir($path . 'log/')) mkdir($path . 'log/', 0755, true);

    $estadoAtual = file_exists($path . 'estado.txt') ? trim(file_get_contents($path . 'estado.txt')) : '';
    if ($estadoAtual !== 'ligado') {
        file_put_contents($path . 'estado.txt', 'ligado');
        file_put_contents($path . 'hora.txt',   $hora);
        file_put_contents($path . 'log.txt', "[{$hora}] ligado ({$motivo})\n", FILE_APPEND);
    }
}

function desligarAtuador(string $nome, string $motivo): void {
    $nome_seguro = basename($nome);
    $path = __DIR__ . "/api/files/atuador_{$nome_seguro}/";
    $hora = date('d/m/Y H:i:s');

    if (!is_dir($path))          mkdir($path, 0755, true);
    if (!is_dir($path . 'log/')) mkdir($path . 'log/', 0755, true);

    $estadoAtual = file_exists($path . 'estado.txt') ? trim(file_get_contents($path . 'estado.txt')) : '';
    if ($estadoAtual !== 'desligado') {
        file_put_contents($path . 'estado.txt', 'desligado');
        file_put_contents($path . 'hora.txt',   $hora);
        file_put_contents($path . 'log.txt', "[{$hora}] desligado ({$motivo})\n", FILE_APPEND);
    }
}

// Regras de Cores (Badges)
function statusTemperatura(string $valor): array {
    if (!is_numeric($valor)) return ['texto' => 'N/A',    'classe' => 'text-bg-secondary'];
    if ($valor > 45)         return ['texto' => 'Perigo', 'classe' => 'text-bg-danger'];
    if ($valor > 35)         return ['texto' => 'Alerta', 'classe' => 'text-bg-warning'];
    return                          ['texto' => 'Normal', 'classe' => 'text-bg-success'];
}

function statusHumidade(string $valor): array {
    if (!is_numeric($valor)) return ['texto' => 'N/A',     'classe' => 'text-bg-secondary'];
    if ($valor > 80)         return ['texto' => 'Alto',    'classe' => 'text-bg-warning'];
    if ($valor < 20)         return ['texto' => 'Crítico', 'classe' => 'text-bg-danger'];
    return                          ['texto' => 'Ideal',   'classe' => 'text-bg-success'];
}

function statusLuminosidade(string $valor): array {
    if (!is_numeric($valor)) return ['texto' => 'N/A',      'classe' => 'text-bg-secondary'];
    if ($valor > 10000)      return ['texto' => 'Intenso',  'classe' => 'text-bg-warning'];
    if ($valor < 1000)       return ['texto' => 'Fraco',    'classe' => 'text-bg-info'];
    return                          ['texto' => 'Adequado', 'classe' => 'text-bg-success'];
}

// Lê os valores atuais para injetar no HTML na hora de abrir a página
$dadosTemp = lerSensor('temperatura');
$dadosHum  = lerSensor('humidade');
$dadosLum  = lerSensor('luminosidade');

$status_temp = statusTemperatura($dadosTemp['valor']);
$status_hum  = statusHumidade($dadosHum['valor']);
$status_lum  = statusLuminosidade($dadosLum['valor']);

// ── 5. Inteligência da Estufa (Regras Automáticas) ─────────
$alertas_automaticos = [];

// Muito Quente -> Desliga rega e luz térmica
if (is_numeric($dadosTemp['valor']) && $dadosTemp['valor'] > 35) {
    desligarAtuador('luzTermica', 'temperatura alta automático');
    desligarAtuador('irrigacao',  'temperatura alta automático');
    $alertas_automaticos[] = '🌡️ Temperatura alta (' . $dadosTemp['valor'] . '°C) — atuadores desligados automaticamente.';
}

// Muito Seco -> Liga rega e luz térmica para compensar
if (is_numeric($dadosHum['valor']) && $dadosHum['valor'] < 30) {
    ligarAtuador('irrigacao',  'humidade baixa automático');
    ligarAtuador('luzTermica', 'humidade baixa automático');
    $alertas_automaticos[] = '💧 Humidade baixa (' . $dadosHum['valor'] . '%) — irrigação e Luz Térmica ligadas automaticamente.';
}

// Muito Sol -> Liga ventilação
if (is_numeric($dadosLum['valor']) && $dadosLum['valor'] > 10000) {
    ligarAtuador('luzTermica', 'luminosidade alta automático');
    $alertas_automaticos[] = '☀️ Luminosidade alta (' . $dadosLum['valor'] . ' lux) — Luz Térmica ligada automaticamente.';
}

// ── 6. Leitura do Hardware (Raspberry Pi) ──────────────────
$luzTermica = lerAtuador('luzTermica');
$irrigacao  = lerAtuador('irrigacao');

// Verifica os dois métodos de emergência (O ficheiro do PI ou o ficheiro da Web)
$estadoAlavancaFisica = file_exists(__DIR__ . '/api/files/emergencia/estado.txt') ? trim(file_get_contents(__DIR__ . '/api/files/emergencia/estado.txt')) : '0';
$estadoFicheiroEmergencia = file_exists(__DIR__ . '/api/files/emergencia.txt') ? trim(file_get_contents(__DIR__ . '/api/files/emergencia.txt')) : 'INATIVA';

$emergenciaAtiva = (
    ($_SESSION['emergencia_start'] !== null && (time() - $_SESSION['emergencia_start']) < 30) ||
    ($estadoAlavancaFisica === '1') ||
    ($estadoFicheiroEmergencia === 'ATIVADA')
);

// Se a alavanca física disparar, o PHP apaga as luzes/rega imediatamente na Dashboard
if ($estadoAlavancaFisica === '1') {
    $basePath = __DIR__ . '/api/files/';
    foreach (['luzTermica', 'irrigacao'] as $atuador) {
        $path = $basePath . "atuador_{$atuador}/";
        if (!is_dir($path)) mkdir($path, 0755, true);
        file_put_contents($path . 'estado.txt', 'desligado');
    }
}
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Estufa Inteligente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Share+Tech&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="pattern_background">

<header>
    <nav class="navbar navbar-expand-lg navbar-light">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">Estufa Inteligente</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-center" id="navbarNav">
                <ul class="navbar-nav d-flex align-items-center">
                    <li class="nav-item"><a class="nav-link active menu-item" href="dashboard.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link menu-item" href="historico.php">Histórico</a></li>
                    <li class="nav-item"><a class="nav-link menu-item" href="imagem.php">WebCam</a></li>
                    <li class="nav-item"><a class="nav-link menu-item" href="estatisticas.php">Estatísticas</a></li>
                </ul>
                <div class="ms-auto">
                    <form action="logout.php" method="post">
                        <button type="submit" class="btn btn-outline-secondary d-flex align-items-center gap-2">
                            <span class="text-muted small"><b><?= htmlspecialchars($_SESSION['username']) ?></b></span>
                            <span class="vr"></span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-box-arrow-right" viewBox="0 0 16 16">
                                <path fill-rule="evenodd" d="M10 12.5a.5.5 0 0 1-.5.5h-8a.5.5 0 0 1-.5-.5v-9a.5.5 0 0 1 .5-.5h8a.5.5 0 0 1 .5.5v2a.5.5 0 0 0 1 0v-2A1.5 1.5 0 0 0 9.5 2h-8A1.5 1.5 0 0 0 0 3.5v9A1.5 1.5 0 0 0 1.5 14h8a1.5 1.5 0 0 0 1.5-1.5v-2a.5.5 0 0 0-1 0v2z"/>
                                <path fill-rule="evenodd" d="M15.854 8.354a.5.5 0 0 0 0-.708l-3-3a.5.5 0 0 0-.708.708L14.293 7.5H5.5a.5.5 0 0 0 0 1h8.793l-2.147 2.146a.5.5 0 0 0 .708.708l3-3z"/>
                            </svg>
                            Sair
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </nav>
</header>

<p><img src="imagens/estufa.png" alt="Estufa" class="center"></p>

<h1><b>Estado da Estufa</b></h1>
<br>

<?php foreach ($alertas_automaticos as $alerta): ?>
<div class="container">
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <strong>Automático:</strong> <?= htmlspecialchars($alerta) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
</div>
<?php endforeach; ?>

<div class="container">
    <div class="card">
        <div class="card-header text-center"><b>Tabela dos Sensores</b></div>
        <div class="card-body">
            <table class="table_black">
                <tr class="icon">
                    <th><div>🌡</div><div style="font-size:18px">Sensor de Temperatura</div></th>
                    <th><div>💧</div><div style="font-size:18px">Sensor de Humidade</div></th>
                    <th><div>☀️</div><div style="font-size:18px">Sensor de Luminosidade</div></th>
                </tr>
                <tr>
                    <th id="valor-temperatura"><?= htmlspecialchars($dadosTemp['valor']) ?>ºC</th>
                    <th id="valor-humidade"><?= htmlspecialchars($dadosHum['valor']) ?>%</th>
                    <th id="valor-luminosidade"><?= htmlspecialchars($dadosLum['valor']) ?> lux</th>
                </tr>
                <tr>
                    <th id="hora-temperatura"><?= htmlspecialchars($dadosTemp['hora']) ?></th>
                    <th id="hora-humidade"><?= htmlspecialchars($dadosHum['hora']) ?></th>
                    <th id="hora-luminosidade"><?= htmlspecialchars($dadosLum['hora']) ?></th>
                </tr>
                <tr>
                    <th><span id="status-temperatura"  class="badge rounded-pill <?= $status_temp['classe'] ?>"><?= $status_temp['texto'] ?></span></th>
                    <th><span id="status-humidade"     class="badge rounded-pill <?= $status_hum['classe'] ?>"><?= $status_hum['texto'] ?></span></th>
                    <th><span id="status-luminosidade" class="badge rounded-pill <?= $status_lum['classe'] ?>"><?= $status_lum['texto'] ?></span></th>
                </tr>
            </table>
        </div>
    </div>
</div>

<br>

<div class="container" id="atuadores">
    <div class="card">
        <div class="card-header text-center"><b>Tabela dos Atuadores</b></div>
        <div class="card-body">
            <table class="table_black">
                <tr class="icon">
                    <th><div>💨</div><div style="font-size:18px">Luz Térmica</div></th>
                    <th><div>🚰</div><div style="font-size:18px">Irrigação</div></th>
                </tr>
                <tr>
                    <th id="estado-luzTermica"><?= ucfirst($luzTermica['estado']) ?></th>
                    <th id="estado-irrigacao"><?= ucfirst($irrigacao['estado']) ?></th>
                </tr>
                <tr>
                    <th id="hora-luzTermica"><?= htmlspecialchars($luzTermica['hora']) ?></th>
                    <th id="hora-irrigacao"><?= htmlspecialchars($irrigacao['hora']) ?></th>
                </tr>

                <?php if ($is_admin || $is_operador): ?>
                <tr>
                    <?php foreach (['luzTermica', 'irrigacao'] as $nome): 
                        $dados = lerAtuador($nome);
                    ?>
                    <th style="text-align:center">
                        <form method="post" action="<?= $_SERVER['PHP_SELF'] ?>#atuadores">
                            <input type="hidden" name="atuador" value="<?= $nome ?>">
                            <div class="form-switch">
                                <strong>OFF</strong>
                                <label class="switch">
                                    <input type="checkbox"
                                           name="estado_<?= $nome ?>"
                                           <?= $dados['estado'] === 'ligado' ? 'checked' : '' ?>
                                           onchange="this.form.submit()">
                                    <span class="slider"></span>
                                </label>
                                <strong>ON</strong>
                            </div>
                        </form>
                    </th>
                    <?php endforeach; ?>
                </tr>
                <?php else: ?>
                <tr>
                    <td colspan="2">
                        <em>Apenas utilizadores com perfil Admin ou Operador podem controlar atuadores</em>
                    </td>
                </tr>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>

<?php if ($is_admin): ?>
<div style="display:flex; justify-content:center; align-items:center; height:8vh;margin-top: 30px;">
    <form method="post" action="<?= $_SERVER['PHP_SELF'] ?>" id="form-emergencia">
        <input type="hidden" name="emergencia_web" value="1">
        <button type="submit" id="botao-emergencia" 
            style="padding:10px 150px; font-size:20px; border:none; background-color:<?= $emergenciaAtiva ? '#cc0000' : '#26272B' ?>; color:white; border-radius:5px; cursor:pointer; font-weight:bold;"
            <?= $emergenciaAtiva ? 'disabled' : '' ?>>
            <b><?= $emergenciaAtiva ? 'EMERGÊNCIA ATIVA' : 'EMERGÊNCIA - DESLIGAR TUDO' ?></b>
        </button>
    </form>
</div>
<?php endif; ?>

<br>

<div class="container">
    <div class="card">
        <div class="card-header text-center"><b>
            Previsão Meteorológica — Leiria</b>
        </div>

        <div class="card-body">
            <div class="row text-center justify-content-center" id="previsao-ipma">
                <p class="text-muted">A carregar previsão...</p>
            </div>

            <small class="text-white-50 d-block text-end mt-2" id="ipma-update"></small>
        </div>
    </div>
</div>

<br>

<script src="ipma.js"></script>
<script>
const INTERVALO_SENSORES  = 5000;
const INTERVALO_ATUADORES = 3000;

// Atualiza a tabela dos sensores silenciosamente (Sem F5)
async function atualizarSensores() {
    const sensores = [
        { nome: 'temperatura',  unidade: 'ºC' },
        { nome: 'humidade',     unidade: '%' },
        { nome: 'luminosidade', unidade: ' lux' },
    ];

    for (const s of sensores) {
        try {
            const [resValor, resHora] = await Promise.all([
                fetch(`api/files/sensor_${s.nome}/valor.txt?t=${Date.now()}`),
                fetch(`api/files/sensor_${s.nome}/hora.txt?t=${Date.now()}`)
            ]);

            if (!resValor.ok || !resHora.ok) continue;

            const valor = (await resValor.text()).trim();
            const hora  = (await resHora.text()).trim();

            const elValor  = document.getElementById(`valor-${s.nome}`);
            const elHora   = document.getElementById(`hora-${s.nome}`);
            const elStatus = document.getElementById(`status-${s.nome}`);

            if (elValor)  elValor.textContent  = valor + s.unidade;
            if (elHora)   elHora.textContent   = hora;
            if (elStatus) {
                const { texto, classe } = calcularStatus(s.nome, valor);
                elStatus.textContent = texto;
                elStatus.className   = `badge rounded-pill ${classe}`;
            }

            // Verifica se quebrou alguma regra para lançar um pop-up
            verificarLimites(s.nome, parseFloat(valor));

        } catch (e) {
            console.error(`Erro sensor ${s.nome}:`, e);
        }
    }
}

// Lógica JavaScript para calcular os alertas (Espelho do PHP)
function calcularStatus(sensor, valor) {
    const v = parseFloat(valor);
    if (isNaN(v)) return { texto: 'N/A', classe: 'text-bg-secondary' };

    if (sensor === 'temperatura') {
        if (v > 45) return { texto: 'Perigo',   classe: 'text-bg-danger' };
        if (v > 35) return { texto: 'Alerta',   classe: 'text-bg-warning' };
        return             { texto: 'Normal',   classe: 'text-bg-success' };
    }
    if (sensor === 'humidade') {
        if (v > 80) return { texto: 'Alto',     classe: 'text-bg-warning' };
        if (v < 20) return { texto: 'Crítico',  classe: 'text-bg-danger' };
        return             { texto: 'Ideal',    classe: 'text-bg-success' };
    }
    if (sensor === 'luminosidade') {
        if (v > 10000) return { texto: 'Intenso',  classe: 'text-bg-warning' };
        if (v < 1000)  return { texto: 'Fraco',    classe: 'text-bg-info' };
        return                { texto: 'Adequado', classe: 'text-bg-success' };
    }
    return { texto: 'N/A', classe: 'text-bg-secondary' };
}

// Cria pop-ups dinâmicos no ecrã se algo estiver crítico
function verificarLimites(sensor, valor) {
    if (isNaN(valor)) return;

    let mensagem = null;
    if (sensor === 'temperatura' && valor > 35)
        mensagem = `🌡️ Temperatura alta (${valor}°C) — atuadores desligados automaticamente.`;
    if (sensor === 'humidade' && valor < 30)
        mensagem = `💧 Humidade baixa (${valor}%) — irrigação e Luz Térmica ligadas automaticamente.`;
    if (sensor === 'luminosidade' && valor > 10000)
        mensagem = `☀️ Luminosidade alta (${valor} lux) — Luz Térmica ligada automaticamente.`;

    if (mensagem) mostrarAlerta(mensagem, 'warning');
}

// Atualiza a tabela dos atuadores silenciosamente
async function atualizarAtuadores() {
    const atuadores = ['luzTermica', 'irrigacao'];

    for (const nome of atuadores) {
        try {
            const [resEstado, resHora] = await Promise.all([
                fetch(`api/files/atuador_${nome}/estado.txt?t=${Date.now()}`),
                fetch(`api/files/atuador_${nome}/hora.txt?t=${Date.now()}`)
            ]);

            if (!resEstado.ok || !resHora.ok) continue;

            const estado = (await resEstado.text()).trim();
            const hora   = (await resHora.text()).trim();

            const elEstado = document.getElementById(`estado-${nome}`);
            const elHora   = document.getElementById(`hora-${nome}`);
            const elSwitch = document.querySelector(`input[name="estado_${nome}"]`);

            if (elEstado) elEstado.textContent = estado === 'ligado' ? 'Ligado' : 'Desligado';
            if (elHora)   elHora.textContent   = hora;
            if (elSwitch) elSwitch.checked     = estado === 'ligado';
        } catch (e) {
            console.error(`Erro atuador ${nome}:`, e);
        }
    }
}

// Vigia constantemente o ficheiro do Raspberry Pi para ver se puxaram a alavanca
async function atualizarBotaoFisico() {
    try {
        const res = await fetch(`api/files/emergencia/estado.txt?t=${Date.now()}`);
        if (!res.ok) return;

        const estado = (await res.text()).trim();
        const btn = document.getElementById('botao-emergencia');

        // Se ler '1', a alavanca foi puxada
        if (estado === '1') {
            if (btn) {
                btn.style.backgroundColor = '#cc0000';
                btn.innerHTML = '<b>EMERGÊNCIA ATIVA (VIA ALAVANCA)</b>';
                btn.disabled = true;
            }
            // Desliga os botões visualmente de imediato
            ['luzTermica', 'irrigacao'].forEach(atuador => {
                const elSwitch = document.querySelector(`input[name="estado_${atuador}"]`);
                const elEstado = document.getElementById(`estado-${atuador}`);
                if (elSwitch) elSwitch.checked = false;
                if (elEstado) elEstado.textContent = 'Desligado';
            });
        } else if (btn && btn.innerHTML.includes('ALAVANCA')) {
            // Se ler '0', regressa ao normal
            btn.style.backgroundColor = '#26272B';
            btn.innerHTML = '<b>EMERGÊNCIA - DESLIGAR TUDO</b>';
            btn.disabled = false;
        }
    } catch (e) {
        console.error('Erro ao ler a alavanca física:', e);
    }
}

// Sistema que injeta as bolhas de notificação no HTML
const alertasAtivos = new Set();

function mostrarAlerta(mensagem, tipo = 'warning') {
    if (alertasAtivos.has(mensagem)) return;
    alertasAtivos.add(mensagem);

    const alerta = document.createElement('div');
    alerta.className = `alert alert-${tipo} alert-dismissible fade show`;
    alerta.style.cssText = 'position:fixed; top:80px; right:20px; z-index:1050; max-width:400px;';
    alerta.innerHTML = `<strong>Automático:</strong> ${mensagem}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>`;

    alerta.addEventListener('closed.bs.alert', () => alertasAtivos.delete(mensagem));
    document.body.appendChild(alerta);

    setTimeout(() => {
        alerta.classList.remove('show');
        setTimeout(() => { alerta.remove(); alertasAtivos.delete(mensagem); }, 300);
    }, 8000);
}

// Pedido de Confirmação antes de ativar Emergência Web
const formEmergencia  = document.getElementById('form-emergencia');
const botaoEmergencia = document.getElementById('botao-emergencia');

if (formEmergencia && botaoEmergencia) {
    formEmergencia.addEventListener('submit', function(e) {
        if (!confirm('ATIVAR MODO DE EMERGÊNCIA?\nTodos os atuadores serão desligados!')) {
            e.preventDefault();
        }
    });
}

// Inicia as chamadas na hora que a página carrega
atualizarSensores();
atualizarAtuadores();
atualizarBotaoFisico(); 
previsaoIPMA();

// Mantém os loops a rodar nos intervalos definidos
setInterval(atualizarSensores,  INTERVALO_SENSORES);
setInterval(atualizarAtuadores, INTERVALO_ATUADORES);
setInterval(atualizarBotaoFisico, INTERVALO_ATUADORES); 
setInterval(atualizarPrevisaoIPMA, 3600000); // IPMA de hora em hora

// Proteção para caso falhe a internet ou servidor web
function verificarConexao() {
    if (!navigator.onLine) {
        mostrarAlerta('⚠️ Sem ligação à internet! Os dados podem estar desatualizados.', 'danger');
    }
}

setInterval(verificarConexao, 10000);
window.addEventListener('offline', verificarConexao);
</script>

<footer class="text-center">
    <p style="margin-bottom:0px">João Marto</p>
    <p>Engenharia Informática | Tecnologias de Internet</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>