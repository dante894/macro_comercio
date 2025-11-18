<?php
require_once __DIR__ . '/../config/db.php';
session_start();

$debug = false; // poné true temporalmente si querés mensajes extra
// Tomar email preferentemente desde la sesión (más seguro)
$email = $_SESSION['admin_email'] ?? $_SESSION['email'] ?? '';

if (!$email) {
    // si no hay email en sesión, permitimos usar el campo del formulario (cuidado)
    $email = $_POST['email'] ?? '';
}

if (!$email) {
    die("<div class='alert alert-danger'>⚠️ No se pudo determinar el email del administrador. Iniciá sesión primero.</div>");
}

// Solo permitir si hay sesión de admin: (opcional) validá rol en sesión
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    die("<div class='alert alert-danger'>⚠️ Acceso denegado. Debes iniciar sesión como administrador.</div>");
}

$msg = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $actual = trim($_POST['actual'] ?? '');
    $nueva = trim($_POST['nueva'] ?? '');
    $confirmar = trim($_POST['confirmar'] ?? '');

    if ($actual === '' || $nueva === '' || $confirmar === '') {
        $msg = "<div class='alert alert-warning'>⚠️ Todos los campos son obligatorios.</div>";
    } elseif ($nueva !== $confirmar) {
        $msg = "<div class='alert alert-danger'>❌ Las contraseñas nuevas no coinciden.</div>";
    } else {
        // Buscar en la tabla correcta: 'admins' (según tu BD)
        $stmt = $pdo->prepare("SELECT password FROM usuarios WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $msg = "<div class='alert alert-danger'>❌ Usuario administrador no encontrado (email: " . htmlspecialchars($email) . ").</div>";
            if ($debug) $msg .= "<pre>DEBUG: Query returned empty.</pre>";
        } else {
            $hash_en_db = $user['password'];

            // DEBUG opcional:
            if ($debug) {
                $msg .= "<div class='alert alert-info'>DEBUG: HashLen=" . strlen($hash_en_db) . "</div>";
            }

            // Verificar contraseña actual
            if (password_verify($actual, $hash_en_db)) {
                $hashed = password_hash($nueva, PASSWORD_DEFAULT);
                $update = $pdo->prepare("UPDATE usuarios SET password = ? WHERE email = ?");
                $update->execute([$hashed, $email]);
                $msg = "<div class='alert alert-success'>✅ Contraseña actualizada con éxito.</div>";
            } else {
                $msg = "<div class='alert alert-danger'>❌ Contraseña actual incorrecta. Asegurate de no tener mayúsculas, espacios adicionales o un layout de teclado distinto.</div>";
                if ($debug) {
                    $msg .= "<div class='alert alert-secondary'>DEBUG: password_verify returned false.</div>";
                }
            }
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cambiar Contraseña Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5" style="max-width:600px;">
  <div class="card shadow p-4">
    <h3 class="mb-3 text-center text-primary">🔒 Cambiar Contraseña del Administrador</h3>
    <?= $msg ?>
    <form method="POST">
      <?php if (empty($_SESSION['admin_email']) && empty($_SESSION['email'])): ?>
      <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="text" name="email" class="form-control" required>
      </div>
      <?php else: ?>
      <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="text" name="email" class="form-control" value="<?= htmlspecialchars($email) ?>" readonly>
      </div>
      <?php endif; ?>

      <div class="mb-3">
        <label class="form-label">Contraseña actual</label>
        <input type="password" name="actual" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Nueva contraseña</label>
        <input type="password" name="nueva" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Confirmar nueva contraseña</label>
        <input type="password" name="confirmar" class="form-control" required>
      </div>
      <button type="submit" class="btn btn-primary w-100">Actualizar Contraseña</button>
      <a href="../admin/index.php" class="btn btn-secondary w-100 mt-2">Volver</a>
    </form>
  </div>
</div>
</body>
</html>
