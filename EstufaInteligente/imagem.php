<?php
session_start();

// Proteção para garantir que só utilizadores com login acedem à câmara
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>WebCam - Estufa Inteligente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Share+Tech&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="pattern_background">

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
                    <li class="nav-item"><a class="nav-link active menu-item" href="imagem.php">WebCam</a></li>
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
    <hr style="margin-top:0;">

    <div class="container mt-4 mb-5">
        <h1 class="text-center mb-4"><b>Vigilância em Tempo Real</b></h1>
        
        <div class="row justify-content-center">
            <div class="col-12 col-md-10 col-lg-8">
                <div class="card shadow-lg" style="border: 2px solid #dc3545; border-radius: 10px; overflow: hidden;">
                    
                    <div class="card-header bg-danger text-white d-flex justify-content-between align-items-center" style="font-size: 1.1rem; padding: 15px 20px;">
                        <span><i class="fas fa-video me-2"></i> Câmara de Emergência</span>
                        <span class="badge bg-white text-danger" id="status-alerta" style="font-size: 0.9rem; padding: 8px 12px; border-radius: 20px;">A aguardar imagem...</span>
                    </div>
                    
                    <div class="card-body p-0 text-center" style="background-color: #1a1a1a; min-height: 400px; display: flex; align-items: center; justify-content: center;">
                        
                        <img id="feed-webcam" src="imagens_capturadas/webcam.jpg" alt="Aguardando Feed da WebCam" 
                             style="width: 100%; height: auto; max-height: 600px; object-fit: contain; display: block; margin: 0 auto;">
                             
                    </div>
                    
                    <div class="card-footer text-muted text-center" style="background-color: #f8f9fa;">
                        <small>Última atualização: <span id="hora-atualizacao" class="fw-bold">--:--:--</span></small>
                    </div>
                    
                </div>
            </div>
        </div>
    </div>

    <footer style="background-color: #F0F0F0;" class="text-center py-3 mt-auto">
        <p style="margin-bottom: 0px">João Marto</p>
        <p>Engenharia Informática | Tecnologias de Internet</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function atualizarWebcam() {
            const imgElement = document.getElementById('feed-webcam');
            const horaElement = document.getElementById('hora-atualizacao');
            const statusElement = document.getElementById('status-alerta');
            
            // Caminho para a pasta onde o upload.php vai gravar a imagem
            const caminhoImagem = 'imagens_capturadas/webcam.jpg';
            // Adiciona timestamp ao URL para forçar o browser a contornar a cache
            const novoSrc = caminhoImagem + '?t=' + new Date().getTime();
            
            const tmpImg = new Image();
            
            // Se a imagem carregar com sucesso
            tmpImg.onload = function() {
                imgElement.src = novoSrc;
                // Torna a imagem visível caso tenha estado escondida
                imgElement.style.opacity = '1'; 
                
                const agora = new Date();
                // Formata a hora para HH:MM:SS
                horaElement.innerText = agora.toLocaleTimeString('pt-PT');
                
                statusElement.innerText = "Sinal Recebido";
                // Limpa as classes de cor do badge para evitar sobreposição
                statusElement.className = "badge bg-white text-success";
            };
            
            // Se a imagem não existir na pasta ou não puder ser lida
            tmpImg.onerror = function() {
                statusElement.innerText = "Sem sinal";
                statusElement.className = "badge bg-white text-danger";
                // Reduz um bocado a opacidade do ícone quebrado
                imgElement.style.opacity = '0.5'; 
            };
            
            // Inicia o carregamento da imagem invisível
            tmpImg.src = novoSrc;
        }

        // Executa imediatamente e depois a cada 2 segundos
        atualizarWebcam();
        setInterval(atualizarWebcam, 2000);
    </script>
</body>
</html>