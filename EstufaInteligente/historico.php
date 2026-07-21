<?php
session_start();

// ── 1. Segurança e Permissões ──────────────────────────────
// Redireciona quem não tiver feito login
if (!isset($_SESSION['username'])) {
    header("refresh:5;url=index.php");
    die("Acesso Restrito. Redirecionando para login...");
}

// Define quem pode apagar o histórico (Apenas Admin e Operador)
$is_admin    = ($_SESSION['role'] === 'admin');
$is_operador = ($_SESSION['role'] === 'operador');
$canDelete   = ($is_admin || $is_operador);

// ── 2. Funções de Leitura de Dados ─────────────────────────

// Mapeia o nome do sensor/atuador para o caminho exato do seu ficheiro log.txt
function caminhoLog(string $tipo): string {
    $mapa = [
        'sensor_temperatura'  => 'sensor_temperatura',
        'sensor_humidade'     => 'sensor_humidade',
        'sensor_luminosidade' => 'sensor_luminosidade',
        'luzTermica'          => 'atuador_luzTermica',
        'irrigacao'           => 'atuador_irrigacao',
    ];
    if (!isset($mapa[$tipo])) return '';
    return __DIR__ . "/api/files/{$mapa[$tipo]}/log.txt"; 
}

// Lê o ficheiro de log e devolve as linhas invertidas (mais recentes no topo)
function getHistorico(string $tipo): array {
    $caminho = caminhoLog($tipo);
    if (!$caminho || !file_exists($caminho)) return [];
    
    $linhas = file($caminho, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    return !empty($linhas) ? array_reverse($linhas) : [];
}

// ── 3. Lógica para Apagar Histórico ────────────────────────

// Se receber um POST para apagar e o utilizador tiver permissão
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_history']) && $canDelete) {
    $tipo    = $_POST['tipo'] ?? '';
    $caminho = caminhoLog($tipo);

    // Esvazia o ficheiro de texto
    if ($caminho && file_exists($caminho)) {
        file_put_contents($caminho, '');
    }

    // Recarrega a página passando o nome do componente apagado no URL
    header("Location: historico.php?cleared=" . urlencode($tipo));
    exit;
}

// Dicionário para converter o código do componente num nome bonito para a mensagem de sucesso
$nomesLegiveis = [
    'sensor_temperatura'  => 'Temperatura',
    'sensor_humidade'     => 'Humidade',
    'sensor_luminosidade' => 'Luminosidade',
    'luzTermica'          => 'Luz Térmica',
    'irrigacao'           => 'Irrigação',
];
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Histórico - Estufa Inteligente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Share+Tech&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="pattern_background">

<nav class="navbar navbar-expand-lg navbar-light">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">Estufa Inteligente</a>
        <div class="collapse navbar-collapse justify-content-center">
            <ul class="navbar-nav d-flex align-items-center">
                <li class="nav-item"><a class="nav-link menu-item" href="dashboard.php">Home</a></li>
                <li class="nav-item"><a class="nav-link active menu-item" href="historico.php">Histórico</a></li>
                <li class="nav-item"><a class="nav-link menu-item" href="imagem.php">WebCam</a></li>
                <li class="nav-item"><a class="nav-link menu-item" href="estatisticas.php">Estatísticas</a></li>
            </ul>
        </div>
    </div>
</nav>

<?php if (isset($_GET['cleared']) && isset($nomesLegiveis[$_GET['cleared']])): ?>
<div class="alert alert-success alert-dismissible fade show mx-3 mt-3" id="alerta-sucesso">
    Histórico de <b><?= htmlspecialchars($nomesLegiveis[$_GET['cleared']]) ?></b> apagado com sucesso!
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="container mt-4">
    <h1 class="h2 text-center mb-4"><b>Histórico de Sensores e Atuadores</b></h1>

    <ul class="nav nav-tabs" id="myTab" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#sensores" type="button">Sensores</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#atuadores" type="button">Atuadores</button></li>
    </ul>

    <div class="tab-content p-3 border border-top-0 rounded-bottom">

        <div class="tab-pane fade show active" id="sensores">
            <div class="row">
                <?php
                // Definição dos dados para criar os cartões automaticamente
                $sensores = [
                    'sensor_temperatura'  => ['titulo' => 'Temperatura',  'icone' => '🌡️', 'unidade' => 'ºC'],
                    'sensor_humidade'     => ['titulo' => 'Humidade',     'icone' => '💧', 'unidade' => '%'],
                    'sensor_luminosidade' => ['titulo' => 'Luminosidade', 'icone' => '☀️', 'unidade' => 'lux'],
                ];
                
                // Percorre cada sensor e constrói o seu HTML
                foreach ($sensores as $tipo => $info):
                    $historico = getHistorico($tipo);
                ?>
                <div class="col-md-4 mb-4">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h2 class="h5 mb-0"><?= $info['icone'] ?> <b><?= $info['titulo'] ?></b></h2>
                            
                            <?php if ($canDelete): ?>
                            <form method="post" onsubmit="return confirm('Apagar histórico de <?= $info['titulo'] ?>?')">
                                <input type="hidden" name="tipo" value="<?= $tipo ?>">
                                <button type="submit" name="clear_history" class="btn btn-danger btn-sm">Apagar</button>
                            </form>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <ul class="list-group list-group-flush">
                                <?php if (empty($historico)): ?>
                                    <li class="list-group-item text-muted">Sem registos</li>
                                <?php else: ?>
                                    <?php foreach (array_slice($historico, 0, 12) as $linha): ?>
                                        <li class="list-group-item"><?= htmlspecialchars($linha) ?> <?= $info['unidade'] ?></li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="tab-pane fade" id="atuadores">
            <div class="row justify-content-center">
                <?php
                // Definição dos atuadores para a construção automática
                $atuadores = [
                    'luzTermica' => ['titulo' => 'Luz Térmica', 'icone' => '💨'],
                    'irrigacao'  => ['titulo' => 'Irrigação',   'icone' => '🚰'],
                ];
                
                // Percorre cada atuador e constrói o seu HTML
                foreach ($atuadores as $tipo => $info):
                    $historico = getHistorico($tipo);
                ?>
                <div class="col-md-5 mb-4">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h2 class="h5 mb-0"><?= $info['icone'] ?> <b><?= $info['titulo'] ?></b></h2>
                            
                            <?php if ($canDelete): ?>
                            <form method="post" onsubmit="return confirm('Apagar histórico de <?= $info['titulo'] ?>?')">
                                <input type="hidden" name="tipo" value="<?= $tipo ?>">
                                <button type="submit" name="clear_history" class="btn btn-danger btn-sm">Apagar</button>
                            </form>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <ul class="list-group list-group-flush">
                                <?php if (empty($historico)): ?>
                                    <li class="list-group-item text-muted">Sem registos</li>
                                <?php else: ?>
                                    <?php foreach (array_slice($historico, 0, 12) as $linha): ?>
                                        <li class="list-group-item"><?= htmlspecialchars($linha) ?></li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<footer style="background-color:#F0F0F0" class="text-center py-3">
    <p style="margin-bottom:0px">João Marto</p>
    <p>Engenharia Informática | Tecnologias de Internet</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Fecha a mensagem verde de sucesso automaticamente passado 5 segundos
    const alerta = document.getElementById('alerta-sucesso');
    if (alerta) {
        setTimeout(() => bootstrap.Alert.getOrCreateInstance(alerta).close(), 5000);
    }
</script>
</body>
</html>