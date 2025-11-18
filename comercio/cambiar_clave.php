<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/navbar.php';

if (!isset($_SESSION['id'])) {
    header("Location: /MACRO_COMERCIO_V5/public/login.php");
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $actual = $_POST['actual'] ?? '';
    $nueva = $_POST['nueva'] ?? '';
    $nueva2 = $_POST['nueva2'] ?? '';

    if (strlen($nueva) < 8) $errors[] = "La nueva contraseña debe tener al menos 8 caracteres.";
    if ($nueva !== $nueva2) $errors[] = "Las contraseñas nuevas no coinciden.";

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT password FROM usuarios WHERE id = ?");
        $stmt->execute([$_SESSION['id']]);
        $u = $stmt->fetch();

        if (!$u || !password_verify($actual, $u['password'])) {
            $errors[] = "La contraseña actual es incorrecta.";
        } else {
            $hash = password_hash($nueva, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
            $stmt->execute([$hash, $_SESSION['id']]);

            $success = "Contraseña actualizada correctamente.";
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Cambiar Contraseña</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="padding-top:90px;">
<div class="container col-md-6">

<h3>Cambiar Contraseña</h3>

<?php if($success): ?>
    <div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>

<?php if(!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul>
            <?php foreach($errors as $e): ?><li><?= $e ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post">
    <label>Contraseña Actual</label>
    <input type="password" name="actual" class="form-control mb-3" required>

    <label>Nueva Contraseña</label>
    <input type="password" name="nueva" class="form-control mb-3" minlength="8" required>

    <label>Repetir Nueva Contraseña</label>
    <input type="password" name="nueva2" class="form-control mb-3" minlength="8" required>

    <button class="btn btn-primary">Actualizar</button>
</form>

</div>
</body>

</html>
