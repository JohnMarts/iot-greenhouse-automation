<?php
session_start();

// Proteção da página: obriga a ter sessão iniciada
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

// ============================================================
// LÊ O VALOR ATUAL (TEMPO REAL)
// ============================================================
function lerValorAtual(string $sensor): string
{
    $path = __DIR__ . "/api/files/sensor_{$sensor}/valor.txt";
    return file_exists($path) ? trim(file_get_contents($path)) : '--';
}

// Carrega os valores numéricos que vão aparecer nas etiquetas do topo
$valorTemp = lerValorAtual('temperatura');
$valorHum = lerValorAtual('humidade');
$valorLum = lerValorAtual('luminosidade');
?>

<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Estatísticas - Estufa Inteligente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Share+Tech&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
                        <li class="nav-item"><a class="nav-link menu-item" href="dashboard.php">Home</a></li>
                        <li class="nav-item"><a class="nav-link menu-item" href="historico.php">Histórico</a></li>
                        <li class="nav-item"><a class="nav-link menu-item" href="imagem.php">WebCam</a></li>
                        <li class="nav-item"><a class="nav-link active menu-item"
                                href="estatisticas.php">Estatísticas</a></li>
                    </ul>
                    <div class="ms-auto">
                        <form action="logout.php" method="post">
                            <button type="submit" class="btn btn-outline-secondary d-flex align-items-center gap-2">
                                <span class="text-muted small"><b><?= htmlspecialchars($_SESSION['username']) ?></b></span>
                                <span class="vr"></span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor"
                                    class="bi bi-box-arrow-right" viewBox="0 0 16 16">
                                    <path fill-rule="evenodd"
                                        d="M10 12.5a.5.5 0 0 1-.5.5h-8a.5.5 0 0 1-.5-.5v-9a.5.5 0 0 1 .5-.5h8a.5.5 0 0 1 .5.5v2a.5.5 0 0 0 1 0v-2A1.5 1.5 0 0 0 9.5 2h-8A1.5 1.5 0 0 0 0 3.5v9A1.5 1.5 0 0 0 1.5 14h8a1.5 1.5 0 0 0 1.5-1.5v-2a.5.5 0 0 0-1 0v2z" />
                                    <path fill-rule="evenodd"
                                        d="M15.854 8.354a.5.5 0 0 0 0-.708l-3-3a.5.5 0 0 0-.708.708L14.293 7.5H5.5a.5.5 0 0 0 0 1h8.793l-2.147 2.146a.5.5 0 0 0 .708.708l3-3z" />
                                </svg>
                                Sair
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <div class="container mt-4">
        <h1 class="text-center mb-4"><b>Análise de Estatísticas</b></h1>
        <div class="card">
            <div class="card-body mt-2">
                
                <div class="row text-center mb-4 g-2">
                    <div class="col-4">
                        <small class="text-white-50 d-block font-weight-bold">Temperatura</small>
                        <span class="badge bg-danger bg-opacity-25 text-danger mt-1">
                            <span id="current-temp"><?= $valorTemp ?></span>°C
                        </span>
                    </div>
                    <div class="col-4">
                        <small class="text-white-50 d-block font-weight-bold">Humidade</small>
                        <span class="badge bg-primary bg-opacity-25 text-primary mt-1">
                            <span id="current-hum"><?= $valorHum ?></span>%
                        </span>
                    </div>
                    <div class="col-4">
                        <small class="text-white-50 d-block font-weight-bold">Luminosidade</small>
                        <span class="badge bg-warning bg-opacity-25 text-warning mt-1">
                            <span id="current-lum"><?= $valorLum ?></span> Lux
                        </span>
                    </div>
                </div>

                <div class="chart-container" style="position: relative; height: 400px; width: 100%;">
                    <canvas id="multiChart"></canvas>
                </div>
                
            </div>
        </div>
    </div>

    <br>

    <footer style="background-color: #F0F0F0" class="text-center">
        <p style="margin-bottom: 0px">João Marto</p>
        <p>Engenharia Informática | Tecnologias de Internet</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <script>
        // Função auxiliar partilhada para processar o texto bruto do log.txt (Regex no JS)
        function processarTextoLog(textoBruto) {
            if (!textoBruto || !textoBruto.trim()) return [];
            
            return textoBruto.trim().split('\n')
                .filter(l => l.trim())
                .slice(-20) 
                .map(linha => {
                    const m = linha.match(/(\d{2}:\d{2}):\d{2}.*?([\d.]+)$/);
                    return m ? { hora: m[1], valor: parseFloat(m[2]) } : null;
                })
                .filter(Boolean);
        }

        // Substituído o json_encode por file_get_contents injetado dentro de Strings em JS (Backticks ``)
        const dadosIniciais = {
            temperatura: processarTextoLog(`<?= @file_get_contents(__DIR__ . "/api/files/sensor_temperatura/log.txt") ?>`),
            humidade: processarTextoLog(`<?= @file_get_contents(__DIR__ . "/api/files/sensor_humidade/log.txt") ?>`),
            luminosidade: processarTextoLog(`<?= @file_get_contents(__DIR__ . "/api/files/sensor_luminosidade/log.txt") ?>`)
        };

        const ctx = document.getElementById('multiChart').getContext('2d');

        // Configuração visual e de dados do gráfico multilinhas (Chart.js)
        const multiChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: dadosIniciais.temperatura.map(d => d.hora),
                datasets: [
                    {
                        label: 'Temperatura (°C)',
                        data: dadosIniciais.temperatura.map(d => d.valor),
                        borderColor: 'rgba(255, 99, 132, 1)',
                        backgroundColor: 'rgba(255, 99, 132, 0.05)', 
                        borderWidth: 3,
                        tension: 0.4, 
                        fill: true,
                        pointRadius: 0, 
                        pointHoverRadius: 6, 
                        yAxisID: 'y' // Eixo da esquerda
                    },
                    {
                        label: 'Humidade (%)',
                        data: dadosIniciais.humidade.map(d => d.valor),
                        borderColor: 'rgba(54, 162, 235, 1)',
                        backgroundColor: 'rgba(54, 162, 235, 0.05)',
                        borderWidth: 3,
                        tension: 0.4,
                        fill: true,
                        pointRadius: 0,
                        pointHoverRadius: 6,
                        yAxisID: 'y' // Eixo da esquerda partilhado com a temperatura
                    },
                    {
                        label: 'Luminosidade (Lux)',
                        data: dadosIniciais.luminosidade.map(d => d.valor),
                        borderColor: 'rgba(255, 206, 86, 0.8)',
                        backgroundColor: 'transparent',
                        borderWidth: 2,
                        borderDash: [4, 4], // Linha tracejada
                        tension: 0.4,
                        pointRadius: 0,
                        pointHoverRadius: 4,
                        yAxisID: 'yLum' // Eixo isolado à direita devido à escala alta (ex: 3000 lux)
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        labels: { color: '#FFFFFF', font: { size: 13, weight: 'bold' } }
                    },
                    tooltip: { mode: 'index', intersect: false }
                },
                scales: {
                    x: {
                        ticks: { color: '#ECEFF1' },
                        grid: { color: 'rgba(255, 255, 255, 0.03)' }
                    },
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: { display: true, text: 'Temp (°C) / Hum (%)', color: '#B0BEC5' },
                        ticks: { color: '#ECEFF1' },
                        grid: { color: 'rgba(255, 255, 255, 0.03)' }
                    },
                    yLum: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: { display: true, text: 'Luminosidade (Lux)', color: '#FFD54F' },
                        ticks: { color: '#FFD54F' },
                        grid: { drawOnChartArea: false } // Esconde as linhas de fundo deste eixo para não sobrepor
                    }
                }
            }
        });

        // Atualiza os números das etiquetas do topo a cada segundo via AJAX (Fetch API)
        async function atualizarValoresAtuais() {
            const sensores = ['temperatura', 'humidade', 'luminosidade'];
            const ids = { temperatura: 'current-temp', humidade: 'current-hum', luminosidade: 'current-lum' };

            for (const s of sensores) {
                try {
                    const res = await fetch(`api/files/sensor_${s}/valor.txt?t=${Date.now()}`);
                    if (res.ok) document.getElementById(ids[s]).textContent = (await res.text()).trim();
                } catch (e) { console.error(e); }
            }
        }

        // Lê os ficheiros log.txt a cada x tempo e atualiza as linhas do gráfico dinamicamente
        async function atualizarDadosGrafico() {
            const sensores = ['temperatura', 'humidade', 'luminosidade'];
            const logs = { temperatura: null, humidade: null, luminosidade: null };

            for (const s of sensores) {
                try {
                    const res = await fetch(`api/files/sensor_${s}/log.txt?t=${Date.now()}`);
                    if (!res.ok) continue;

                    const text = await res.text();
                    // Reutiliza a nova função unificada para processar o texto vindo do fetch
                    const linhasProcessadas = processarTextoLog(text);

                    if (linhasProcessadas.length > 0) {
                        logs[s] = linhasProcessadas;
                    }
                } catch (e) {
                    console.error(`Erro no fetch do sensor ${s}:`, e);
                }
            }

            let houveAtualizacao = false;

            if (logs.temperatura && logs.temperatura.length > 0) {
                multiChart.data.labels = logs.temperatura.map(d => d.hora); 
                multiChart.data.datasets[0].data = logs.temperatura.map(d => d.valor);
                houveAtualizacao = true;
            }

            if (logs.humidade && logs.humidade.length > 0) {
                multiChart.data.datasets[1].data = logs.humidade.map(d => d.valor);
                houveAtualizacao = true;
            }

            if (logs.luminosidade && logs.luminosidade.length > 0) {
                multiChart.data.datasets[2].data = logs.luminosidade.map(d => d.valor);
                houveAtualizacao = true;
            }

            if (houveAtualizacao) {
                multiChart.update('none');
            }
        }
        
        // Definição dos temporizadores: (Atualiza badges a cada 2s e o gráfico a cada 5s)
        setInterval(atualizarValoresAtuais, 2000);
        setInterval(atualizarDadosGrafico, 5000);
    </script>
</body>

</html>