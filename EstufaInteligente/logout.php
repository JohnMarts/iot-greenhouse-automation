<?php
session_start();              // Inicia a sessão
session_unset();              // Remove todas as variáveis da sessão
session_destroy();            // Destroi a sessão atual

// Redireciona para a página inicial (index.php)
header("Location: index.php");
exit;                        
?>