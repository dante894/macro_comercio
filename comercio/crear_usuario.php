<?php
// public/crear_usuario.php
// Alta simple de usuario: crea un registro en la tabla `usuarios`
// Campos en BD: id, nombre, email, password, rol
// Rol forzado: "comercio". Password guardada con password_hash().

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php'; // debe definir $pdo (PDO)

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    // Validaciones básicas
    if ($nombre === '') $errors[] = 'El nombre es obligatorio.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email inválido.';
    if (strlen($password) < 8) $errors[] = 'La contraseña debe tener al menos 8 caracteres.';
    if ($password !== $password2) $errors[] = 'Las contraseñas no coinciden.';

    if (empty($errors)) {
        try {
            // Comprobar si el email ya existe
            $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = 'El email ya está registrado.';
            } else {
                // Hashear la contraseña
                $hash = password_hash($password, PASSWORD_DEFAULT);

                // Insertar usuario con rol 'comercio'
                $stmt = $pdo->prepare('INSERT INTO usuarios (nombre, email, password, rol) VALUES (?, ?, ?, ?)');
                $stmt->execute([$nombre, $email, $hash, 'comercio']);

                $success = 'Usuario creado correctamente.';
                // Limpiar los campos para evitar reenvío visual
                $_POST = [];
            }
        } catch (Throwable $e) {
            error_log('Error crear usuario: ' . $e->getMessage());
            $errors[] = 'Ocurrió un error al crear el usuario.';
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Crear Usuario - Comercio</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background:#f5f7fb; padding-top:80px; }
    .card-center { max-width:720px; margin: 0 auto; }
    .brand { font-weight:700; color:#fff; }
    .topbar { background: linear-gradient(135deg,#667eea 0%,#764ba2 100%); position: fixed; top:0; left:0; right:0; height:64px; z-index:1030; display:flex; align-items:center; }
    .topbar .container { display:flex; align-items:center; gap:12px; }
  </style>
</head>
<body>

<!-- simple topbar -->
<div class="topbar">
  <div class="container">
    <a href="/MACRO_COMERCIO_V5/public/index.php" class="text-white text-decoration-none d-flex align-items-center">
      <i class="fas fa-store fa-lg me-2"></i>
      <span class="brand">Macro Comercios</span>
    </a>
  </div>
</div>

<main class="container py-4">
  <div class="card card-center shadow-sm">
    <div class="card-body">
      <h4 class="card-title mb-3"><i class="fas fa-user-plus me-2"></i>Registrar Comercio (Usuario)</h4>

      <?php if ($success): ?>
        <div class="alert alert-success d-flex justify-content-between align-items-center">
          <div><i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
          <div>
            <a href="/MACRO_COMERCIO_V5/public/login.php" class="btn btn-sm btn-light">Ir al login</a>
          </div>
        </div>
      <?php endif; ?>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
          <ul class="mb-0">
            <?php foreach ($errors as $err): ?>
              <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" novalidate>
    <?php
    // Capturar errores específicos por campo
    $errNombre = '';
    $errEmail = '';
    $errPass = '';
    $errPass2 = '';

    if (!empty($errors)) {
        foreach ($errors as $err) {
            if (strpos($err, 'nombre') !== false || strpos($err, 'Nombre') !== false) {
                $errNombre = $err;
            }
            if (strpos($err, 'Email') !== false || strpos($err, 'email') !== false) {
                $errEmail = $err;
            }
            if (strpos($err, 'contraseña') !== false && strpos($err, 'coinciden') === false) {
                $errPass = $err;
            }
            if (strpos($err, 'coinciden') !== false) {
                $errPass2 = $err;
            }
        }
    }
    ?>

    <div class="row g-3">

        <!-- Nombre -->
        <div class="col-md-6">
            <label class="form-label">Nombre</label>
            <input 
                name="nombre" 
                class="form-control <?= $errNombre ? 'is-invalid' : '' ?>" 
                required
                value="<?= htmlspecialchars($_POST['nombre'] ?? '', ENT_QUOTES) ?>"
            >
            <?php if ($errNombre): ?>
                <div class="invalid-feedback">
                    <?= htmlspecialchars($errNombre, ENT_QUOTES) ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Email -->
        <div class="col-md-6">
            <label class="form-label">Email</label>
            <input 
                name="email"
                type="email"
                class="form-control <?= $errEmail ? 'is-invalid' : '' ?>" 
                required
                value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES) ?>"
            >
            <?php if ($errEmail): ?>
                <div class="invalid-feedback">
                    <?= htmlspecialchars($errEmail, ENT_QUOTES) ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Contraseña -->
        <div class="col-md-6">
            <label class="form-label">Contraseña</label>
            <input 
                name="password"
                type="password"
                class="form-control <?= $errPass ? 'is-invalid' : '' ?>" 
                required minlength="8"
            >
            <div class="form-text">Mínimo 8 caracteres</div>

            <?php if ($errPass): ?>
                <div class="invalid-feedback">
                    <?= htmlspecialchars($errPass, ENT_QUOTES) ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Repetir Contraseña -->
        <div class="col-md-6">
            <label class="form-label">Repetir Contraseña</label>
            <input 
                name="password2"
                type="password"
                class="form-control <?= $errPass2 ? 'is-invalid' : '' ?>" 
                required minlength="8"
            >

            <?php if ($errPass2): ?>
                <div class="invalid-feedback">
                    <?= htmlspecialchars($errPass2, ENT_QUOTES) ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Botones -->
    <div class="d-flex justify-content-between align-items-center mt-4">
        <div class="text-muted small">Al crear el usuario se asignará el rol <strong>comercio</strong>.</div>
        <div class="d-flex gap-2">
            <a href="/MACRO_COMERCIO_V5/public/login.php" class="btn btn-outline-secondary">Volver</a>
            <button class="btn btn-primary" type="submit"><i class="fas fa-check me-1"></i> Crear Usuario</button>
        </div>
    </div>

</form>
    </div>
  </div>
</main>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>