<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'comercio') {
    header("Location: /MACRO_COMERCIO_V5/public/login.php");
    exit;
}

$uid = $_SESSION['id'];

$stmt = $pdo->prepare("SELECT * FROM comercios WHERE usuario_id = ?");
$stmt->execute([$uid]);
$comercio = $stmt->fetch();

if (!$comercio) {
    echo "<div class='container' style='padding-top:100px;'><p>No tenés un comercio registrado aún.</p></div>";
    exit;
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Mi Comercio</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body style="padding-top:90px;">
<div class="container col-md-8">

<h3>Datos de Mi Comercio</h3>

<table class="table table-bordered mt-3">
    <tr><th>Nombre</th><td><?= htmlspecialchars($comercio['nombre']) ?></td></tr>
    <tr><th>Dirección</th><td><?= htmlspecialchars($comercio['direccion']) ?></td></tr>
    <tr><th>Teléfono</th><td><?= htmlspecialchars($comercio['telefono']) ?></td></tr>
    <tr><th>Descripción</th><td><?= nl2br(htmlspecialchars($comercio['descripcion'])) ?></td></tr>
</table>

</div>
</body>
</html>
