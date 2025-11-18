<?php 
session_start();
include_once __DIR__ . '/../includes/navbar.php'; 
include_once __DIR__ . '/../config/db.php'; 

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'comercio') { 
    header('Location: /MACRO_COMERCIO_V5/public/login.php'); 
    exit; 
}

$uid = $_SESSION['id'];

// buscar comercio del usuario
$stmt = $pdo->prepare('SELECT id FROM comercios WHERE usuario_id = ? LIMIT 1');
$stmt->execute([$uid]);
$c = $stmt->fetch();

if (!$c) { 
    echo '<div class="container" style="padding-top:100px;"><p>No tenés un comercio registrado aún.</p></div>'; 
    exit; 
}

$comercio_id = $c['id']; 

$stmt = $pdo->prepare('SELECT * FROM ofertas WHERE comercio_id = ? ORDER BY id DESC'); 
$stmt->execute([$comercio_id]);
$ofertas = $stmt->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Mis Ofertas</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>

<body style="padding-top:90px;">
<div class="container py-4">

<h3 class="mb-3">Mis Ofertas</h3>
<a class="btn btn-success mb-3" href="/MACRO_COMERCIO_V5/comercio/agregar_oferta.php">+ Nueva Oferta</a>

<table class="table table-striped align-middle">
    <thead class="table-dark">
        <tr>
            <th>Imagen</th>
            <th>Título</th>
            <th>Vistas</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>

    <tbody>
        <?php foreach($ofertas as $o): ?>
        <tr>
            <td style="width:90px">
                <?php if (!empty($o['imagen'])): ?>
                    <img src="/MACRO_COMERCIO_V5/uploads/ofertas/<?= htmlspecialchars($o['imagen']) ?>" class="img-fluid rounded" style="max-height:70px;">
                <?php else: ?>
                    <span class="text-muted small">Sin imagen</span>
                <?php endif; ?>
            </td>

            <td><?= htmlspecialchars($o['titulo']) ?></td>
            <td><?= intval($o['vistas']) ?></td>

            <td>
                <?php if ($o['estado'] == 1): ?>
                    <span class="badge bg-success">Activa</span>
                <?php else: ?>
                    <span class="badge bg-secondary">Inactiva</span>
                <?php endif; ?>
            </td>

            <td>
                <a class="btn btn-sm btn-primary" href="/MACRO_COMERCIO_V5/comercio/editar_oferta.php?id=<?= $o['id'] ?>">Editar</a>

                <a class="btn btn-sm btn-danger"
                   onclick="return confirm('¿Seguro que querés eliminar esta oferta?');"
                   href="/MACRO_COMERCIO_V5/comercio/eliminar_oferta.php?id=<?= $o['id'] ?>">
                   Eliminar
                </a>

                <?php if ($o['estado'] == 1): ?>
                    <a class="btn btn-sm btn-warning" href="/MACRO_COMERCIO_V5/comercio/toggle_oferta.php?id=<?= $o['id'] ?>&s=0">Desactivar</a>
                <?php else: ?>
                    <a class="btn btn-sm btn-success" href="/MACRO_COMERCIO_V5/comercio/toggle_oferta.php?id=<?= $o['id'] ?>&s=1">Activar</a>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

</div>
</body>
</html>
