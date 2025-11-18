<?php
session_start();
include_once __DIR__ . '/../includes/navbar.php';
include_once __DIR__ . '/../config/db.php';

if($_SESSION['rol'] !== 'comercio'){ header("Location: ../public/login.php"); exit; }

$email = $_SESSION['email'];

$stmt = $pdo->prepare("SELECT id FROM comercios WHERE email = ? LIMIT 1");
$stmt->execute([$email]);
$comercio = $stmt->fetch();

if(!$comercio){ die("No hay comercio asociado"); }

$comercio_id = $comercio['id'];

$id = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("SELECT * FROM ofertas WHERE id = ? AND comercio_id = ?");
$stmt->execute([$id, $comercio_id]);
$oferta = $stmt->fetch();

if(!$oferta){ die("Oferta no encontrada"); }

if($_SERVER['REQUEST_METHOD']==='POST'){

    $titulo = $_POST['titulo'];
    $descripcion = $_POST['descripcion'];
    $foto = $oferta['foto'];

    if(!empty($_FILES['foto']['name'])){
        $foto = time() . "_" . $_FILES['foto']['name'];
        move_uploaded_file($_FILES['foto']['tmp_name'], __DIR__."/../uploads/ofertas/".$foto);
    }

    $stmt = $pdo->prepare("UPDATE ofertas SET titulo=?, descripcion=?, foto=? WHERE id=? AND comercio_id=?");
    $stmt->execute([$titulo, $descripcion, $foto, $id, $comercio_id]);

    header("Location: index.php");
    exit;
}
?>
<!doctype html>
<html><head><meta charset="utf-8"></head>
<body style="padding-top:90px;">
<div class="container py-4">

<h3>Editar Oferta</h3>

<form method="post" enctype="multipart/form-data" class="card p-3">

<label>Título:</label>
<input name="titulo" class="form-control mb-2"
       value="<?= htmlspecialchars($oferta['titulo']) ?>" required>

<label>Descripción:</label>
<textarea name="descripcion" class="form-control mb-2"><?= htmlspecialchars($oferta['descripcion']) ?></textarea>

<label>Foto actual:</label><br>
<img src="/MACRO_COMERCIO_V5/uploads/ofertas/<?= $oferta['foto'] ?>" width="120" class="mb-2">

<label>Nueva foto (opcional):</label>
<input type="file" name="foto" class="form-control mb-3">

<button class="btn text-white w-100" style="background:#6f42c1;">Guardar cambios</button>

</form>

</div>
</body>
</html>
