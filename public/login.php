<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Limpiar buffer si existe antes de iniciar sesión
if (ob_get_level()) {
    ob_end_clean();
}

session_start();
require_once __DIR__ . '/../config/db.php';

$login_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login === '' || $password === '') {
        $login_error = 'Complete usuario y contraseña.';
    } else {
        try {
            if (!isset($pdo) || !$pdo instanceof PDO) {
                throw new Exception('DB no disponible.');
            }

            $sql = 'SELECT id, nombre, email, password, rol 
                    FROM usuarios 
                    WHERE email = :login OR nombre = :login 
                    LIMIT 1';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':login' => $login]);

            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$user) {
                $login_error = 'Usuario o contraseña incorrectos.';
            } else {
                $stored = (string)($user['password'] ?? '');
                $authenticated = false;

                // Verificación segura: solo password_verify() contra hashes
                if ($stored !== '' && password_verify($password, $stored)) {
                    $authenticated = true;
                }

                if ($authenticated) {
                    session_regenerate_id(true);

                    // Guardar rol normalizado en minúsculas para evitar mismatches con ENUM y mayúsculas
                    $_SESSION['user_id'] = (int)$user['id'];
                    $_SESSION['id'] = (int)$user['id'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['nombre'] = $user['nombre'] ?? $user['email'];
                    $_SESSION['user'] = $user['nombre'] ?? $user['email'];
                    $_SESSION['rol'] = strtolower(trim((string)$user['rol']));

                    // Redirección según rol
                    $rol = strtolower(trim((string)$_SESSION['rol']));

                    switch ($rol) {
                        case 'admin':
                            header('Location: /MACRO_COMERCIO_V5/admin/index.php');
                            exit;
                        case 'comercio':
                            header('Location: /MACRO_COMERCIO_V5/comercio/index.php');
                            exit;
                        default:
                            header('Location: /MACRO_COMERCIO_V5/public/index.php');
                            exit;
                    }
                } else {
                    $login_error = 'Usuario o contraseña incorrectos.';
                }
            }
        } catch (Throwable $e) {
            error_log('Error de login: ' . $e->getMessage());
            $login_error = 'Ocurrió un error. Intentá más tarde.';
        }
    }
}

?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Macro Comercios - Login</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
    body {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0;
        padding: 20px;
    }
    .login-card {
        box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        border: none;
        border-radius: 15px;
        overflow: hidden;
        max-width: 450px;
        width: 100%;
    }
    .login-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 30px;
        text-align: center;
    }
    .login-header i {
        font-size: 3rem;
        margin-bottom: 10px;
    }
    .btn-login {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border: none;
        padding: 12px;
        font-weight: 600;
        color: white;
    }
    .btn-login:hover {
        background: linear-gradient(135deg, #5a32a3 0%, #6a3d8f 100%);
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    }
    .back-link {
        color: #667eea;
        text-decoration: none;
        transition: all 0.3s;
        font-size: 0.9rem;
    }
    .back-link:hover {
        color: #5a32a3;
    }
    .form-control:focus {
        border-color: #667eea;
        box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
    }
</style>
</head>
<body>
<div class="login-card">
    <div class="login-header">
        <i class="fas fa-store"></i>
        <h4 class="mb-0">Macro Comercios</h4>
        <small>Iniciar Sesión</small>
    </div>
    <div class="card-body p-4">
        <form method="post" autocomplete="off">
            <div class="mb-3">
                <label class="form-label">
                    <i class="fas fa-user me-1"></i> Usuario o Email
                </label>
                <input name="login" type="text" class="form-control" 
                       placeholder="Ingresa tu usuario o email" 
                       required autofocus 
                       value="<?= htmlspecialchars($_POST['login'] ?? '', ENT_QUOTES) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">
                    <i class="fas fa-lock me-1"></i> Contraseña
                </label>
                <input name="password" type="password" class="form-control" 
                       placeholder="Ingresa tu contraseña" required>
            </div>

            <?php if ($login_error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-circle"></i> 
                    <?= htmlspecialchars($login_error, ENT_QUOTES, 'UTF-8') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="d-grid mb-3">
                <button type="submit" class="btn btn-primary btn-login">
                    <i class="fas fa-sign-in-alt me-1"></i> Iniciar Sesión
                </button>
            </div>
        </form>
        
        
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>