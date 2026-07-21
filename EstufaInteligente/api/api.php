<?php
// Garante que os caracteres especiais (acentos) são processados corretamente
header('Content-Type: text/html; charset=utf-8');

// ── 1. RECEÇÃO DE DADOS (O Arduino/Pi envia para cá via POST) ──────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "Recebido um POST ";

    // Regista a hora exata em que o servidor recebeu a informação
    $hora = date('Y-m-d H:i:s'); 

    // ── 1.1 Processar Sensores (Enviam um "valor") ──
    if (isset($_POST["nome"]) && isset($_POST["valor"])) {
        // Sanitização rigorosa do input contra Path Traversal
        $nome_seguro = basename($_POST["nome"]);
        $file_path = __DIR__ . "/files/" . $nome_seguro;

        // Se a pasta do sensor ainda não existir, cria-a automaticamente com permissões seguras (0755)
        if (!is_dir($file_path)) {
            if (mkdir($file_path, 0755, true)) {
                echo "Pasta: " . $file_path . " criada com sucesso.";
                file_put_contents($file_path . "/nome.txt", $nome_seguro);
            } else {
                echo "Erro ao criar pasta: " . $file_path;
            }
        }

        // Atualiza os valores atuais e adiciona uma nova linha no log (histórico)
        file_put_contents($file_path . "/valor.txt", $_POST['valor']);
        file_put_contents($file_path . "/hora.txt",  $hora);
        file_put_contents($file_path . "/log.txt", $hora . " | valor: " . $_POST['valor'] . PHP_EOL, FILE_APPEND); 
    }

    // ── 1.2 Processar Atuadores/Emergência (Enviam um "estado") ──
    elseif (isset($_POST["nome"]) && isset($_POST["estado"])) {
        // Sanitização rigorosa do input contra Path Traversal
        $nome_seguro = basename($_POST["nome"]);
        $file_path = __DIR__ . "/files/" . $nome_seguro;

        // Se a pasta do atuador ainda não existir, cria-a automaticamente com permissões seguras (0755)
        if (!is_dir($file_path)) {
            if (mkdir($file_path, 0755, true)) {
                echo "Pasta: " . $file_path . " criada com sucesso.";
                file_put_contents($file_path . "/nome.txt", $nome_seguro);
            } else {
                echo "Erro ao criar pasta: " . $file_path;
            }
        }

        // Atualiza os estados atuais e adiciona uma nova linha no log (histórico)
        file_put_contents($file_path . "/estado.txt", $_POST['estado']);
        file_put_contents($file_path . "/hora.txt",   $hora);
        file_put_contents($file_path . "/log.txt", $hora . " | estado:" . $_POST['estado'] . PHP_EOL, FILE_APPEND);
    }

    else {
        // Devolve erro 400 (Bad Request) se a placa enviar um POST incompleto
        http_response_code(400);
        echo "Erro: faltam parâmetros no POST";
    }


// ── 2. CONSULTA DE DADOS (Verificar o estado via GET) ───────────────
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {

    // Só avança se quem chamou a API disser qual é o nome do componente que quer ver
    if (isset($_GET["nome"])) {
        // Sanitização rigorosa do input contra Path Traversal
        $nome_seguro = basename($_GET["nome"]);
        $file_path = __DIR__ . "/files/" . $nome_seguro;

        // Confirma se o componente existe gravado no servidor
        if (file_exists($file_path . "/nome.txt")) {
            
            // Imprime os dados num formato de "Array" visível para debug
            echo "Array \n (";
            echo "\n\t [nome] => " . file_get_contents($file_path . "/nome.txt");

            // Verifica de forma inteligente se é um sensor (lê valor) ou um atuador (lê estado)
            if (file_exists($file_path . "/valor.txt")) {
                echo "\n\t [valor] => " . file_get_contents($file_path . "/valor.txt");
            } else {
                echo "\n\t [estado] => " . file_get_contents($file_path . "/estado.txt");
            }

            echo "\n\t [hora] => " . file_get_contents($file_path . "/hora.txt");
            echo "\n)";
            
        } else {
            http_response_code(400);
            echo "O ficheiro '" . $nome_seguro . "' não existe";
        }
    } else {
        http_response_code(400);
        echo "Faltam parâmetros no GET.";
    }


// ── 3. PROTEÇÃO DE SEGURANÇA ──────────────────────────────────────
} else {
    // Bloqueia qualquer outro método (ex: DELETE, PUT)
    http_response_code(403);
    echo "Método não permitido";
}
?>