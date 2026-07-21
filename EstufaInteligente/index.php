<?php
// Inicia a sessão com configurações seguras
session_start([
    'cookie_httponly' => true,
    'cookie_secure'   => isset($_SERVER['HTTPS']),
    'use_strict_mode' => true
]);

// Carrega os utilizadores do ficheiro protegido
function loadUsers(): array {
    if (!defined('PROTECTED_ACCESS')) define('PROTECTED_ACCESS', true);
    $users = include 'users.php';
    return is_array($users) ? $users : [];
}

// Gera um token JWT assinado
function generateJWT(string $username, string $role): string {
    $secret  = 'CHAVE_SECRETA_DO_PROJETO';
    $header  = base64_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $payload = base64_encode(json_encode([
        'user_id' => $username,
        'role'    => $role,
        'exp'     => time() + 3600
    ]));
    $signature = hash_hmac('sha256', "$header.$payload", $secret);
    return "$header.$payload.$signature";
}

// Valida um token JWT (estrutura, assinatura e expiração)
function validateJWT(string $token): ?array {
    $secret = 'CHAVE_SECRETA_DO_PROJETO';
    $parts  = explode('.', $token);
    if (count($parts) !== 3) return null;

    [$header, $payload, $signature] = $parts;

    $expectedSig = hash_hmac('sha256', "$header.$payload", $secret);
    if (!hash_equals($expectedSig, $signature)) return null;

    $data = json_decode(base64_decode($payload), true);
    if (!$data || $data['exp'] <= time()) return null;

    return $data;
}

// Redireciona se já estiver autenticado com token válido
if (!empty($_SESSION['jwt_token']) && validateJWT($_SESSION['jwt_token'])) {
    header("Location: dashboard.php");
    exit;
}

// Inicializa contadores de tentativas na sessão
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts']    = 0;
    $_SESSION['last_attempt_time'] = 0;
    $_SESSION['locked_until']      = 0;
}

// Processa o formulário de login
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'], $_POST['password'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Verifica se a conta está bloqueada
    if ($_SESSION['locked_until'] > time()) {
        $remaining = ceil(($_SESSION['locked_until'] - time()) / 60);
        $error = "Conta bloqueada. Tente novamente em {$remaining} minuto(s).";
    }
    // Verifica delay mínimo entre tentativas
    elseif ((time() - $_SESSION['last_attempt_time']) < 5) {
        $error = "Aguarde 5 segundos entre tentativas.";
    }
    else {
        $usuarios = loadUsers();

        if (isset($usuarios[$username]) && password_verify($password, $usuarios[$username]['password'])) {
            // Login bem-sucedido
            session_regenerate_id(true);

            $token = generateJWT($username, $usuarios[$username]['role']);

            $_SESSION['jwt_token']         = $token;
            $_SESSION['username']          = $username;
            $_SESSION['role']              = $usuarios[$username]['role'];
            $_SESSION['login_attempts']    = 0;
            $_SESSION['locked_until']      = 0;

            header("Location: dashboard.php");
            exit();
        } else {
            // Login falhado
            $_SESSION['login_attempts']++;
            $_SESSION['last_attempt_time'] = time();
            if ($_SESSION['login_attempts'] >= 5) {
                $_SESSION['locked_until'] = time() + 60; // 1 minutos
                $error = "Muitas tentativas falhadas. Conta bloqueada por 15 minutos.";
            } else {
                $remaining = 5 - $_SESSION['login_attempts'];
                $error = "Credenciais inválidas! Restam {$remaining} tentativa(s).";
            }
        }
    }
}
?>

<!doctype html>
<html lang="pt-PT">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Sistema de Estufa Inteligente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">
    <div class="container d-flex align-items-center" style="min-height: 100vh;">
        <div class="login-container w-100">
            <div class="card shadow-lg login-card">
                <div class="card-body p-0">
                    
                    <div class="text-center mb-4">
                        <h1 style="color: #26272B; font-weight: 700; font-size: 1.6rem;">Estufa Inteligente</h1>
                        <p class="text-muted small m-0">Introduza as suas credenciais para aceder</p>
                    </div>

                    <form method="POST">
                        <?php if (isset($error) && $error): ?>
                            <div class="alert alert-danger text-center mt-3" role="alert">
                                <?php echo htmlspecialchars($error); ?>
                            </div>
                        <?php endif; ?>

                        <div class="mb-4">
                            <label for="user" class="form-label fs-6">Username</label>
                            <input type="text" class="form-control form-input" id="user" name="username" placeholder="Insira aqui o seu username" required>
                        </div>

                        <div class="mb-4">
                            <label for="pass" class="form-label fs-6">Password</label>
                            <input type="password" class="form-control form-input" id="pass" name="password" placeholder="Insira aqui a sua password" required>
                        </div>

                        <button type="submit" class="btn btn-greenhouse w-100 mt-2">
                            Entrar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>