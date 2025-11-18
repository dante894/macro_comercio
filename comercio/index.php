<?php
session_start();
include_once __DIR__ . '/../includes/navbar.php';
include_once __DIR__ . '/../config/db.php';

if($_SESSION['rol'] !== 'comercio'){
    header("Location: ../public/login.php");
    exit;
}

$email = $_SESSION['email'];

$stmt = $pdo->prepare("SELECT id FROM comercios WHERE email = ? LIMIT 1");
$stmt->execute([$email]);
$comercio = $stmt->fetch();

if(!$comercio){ die("No tenés comercio registrado."); }

$comercio_id = $comercio['id'];

$stmt = $pdo->prepare("SELECT * FROM ofertas WHERE comercio_id = ? ORDER BY id DESC");
$stmt->execute([$comercio_id]);
$ofertas = $stmt->fetchAll();
?>
<!doctype html>
<html><head><meta charset="utf-8"></head>
<body style="padding-top:90px;">

<div class="container py-4">
<h3>Mis Ofertas</h3>

<a class="btn btn-success mb-3" href="agregar_oferta.php">+ Nueva Oferta</a>

<table class="table table-bordered">
<thead>
<tr>
 <th>Foto</th>
 <th>Título</th>
 <th>Vistas</th>
 <th>Acciones</th>
</tr>
</thead>
<tbody>

<?php foreach($ofertas as $o): ?>
<tr>
 <td><img src="/MACRO_COMERCIO_V5/uploads/ofertas/<?= htmlspecialchars($o['foto']) ?>" width="70"></td>
 <td><?= htmlspecialchars($o['titulo']) ?></td>
 <td><?= intval($o['vistas']) ?></td>

 <td>
     <a class="btn btn-warning btn-sm" href="editar_oferta.php?id=<?= $o['id'] ?>">Editar</a>

     <a class="btn btn-danger btn-sm"
        onclick="return confirm('¿Eliminar esta oferta?');"
        href="eliminar_oferta.php?id=<?= $o['id'] ?>">
        Eliminar
     </a>
 </td>
</tr>
<?php endforeach; ?>

</tbody>
</table>

</div>
</body>
</html>
