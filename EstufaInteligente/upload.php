<?php
// Verifica se o método é POST
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    echo "Recebido um POST\n";

    // Verifica se a imagem foi enviada no array $_FILES
    if (isset($_FILES['imagem'])) {
        
        // Imprime informações de debug no terminal
        echo "Nome da imagem: " . $_FILES["imagem"]["name"] . PHP_EOL;
        echo "Tamanho: " . $_FILES["imagem"]["size"] . " bytes" . PHP_EOL;
        echo "Pasta temporária: " . $_FILES["imagem"]["tmp_name"] . PHP_EOL;

        $destino = "imagens_capturadas/webcam.jpg"; 

        // Move a imagem temporária para a diretoria final (substitui a antiga)
        if (move_uploaded_file($_FILES["imagem"]["tmp_name"], $destino)) {
            // Quando envias pelo formulário da página WebCam, fica mais elegante redirecionar
            // de volta para a página, em vez de mostrar apenas o texto num ecrã em branco.
            header("Location: imagem.php?upload=sucesso");
            exit();
        } else {
            echo "Lamentamos, mas ocorreu um erro ao fazer upload do seu ficheiro.";
        }

    } else {
        echo "Erro nos dados enviados - não existe elemento 'imagem'.";
    }

} else {
    // Bloqueia acessos diretos pelo browser (GET)
    echo "ERRO: Método não permitido";
    http_response_code(403);
    exit();
}
?>