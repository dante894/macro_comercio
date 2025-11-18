<?php
session_start();
include_once __DIR__ . '/../includes/navbar.php';
include_once __DIR__ . '/../config/db.php';

if($_SESSION['rol'] !== 'comercio'){
    header("Location: ../public/login.php");
    exit;
}

$email = $_SESSION['email'];

// Obtener comercio por email
$stmt = $pdo->prepare("SELECT id FROM comercios WHERE email = ? LIMIT 1");
$stmt->execute([$email]);
$comercio = $stmt->fetch();

if(!$comercio){
    die("No tenés comercio asociado.");
}

$comercio_id = $comercio['id'];

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    $titulo = $_POST['titulo'];
    $descripcion = $_POST['descripcion'];

    // Imagen
    $foto = "default.png";

    if(!empty($_FILES['foto']['name'])){
        $foto = time() . "_" . basename($_FILES['foto']['name']);
        move_uploaded_file($_FILES['foto']['tmp_name'], __DIR__ . "/../uploads/ofertas/" . $foto);
    }

    $stmt = $pdo->prepare("INSERT INTO ofertas (comercio_id, titulo, descripcion, foto, vistas)
                           VALUES (?, ?, ?, ?, 0)");
    $stmt->execute([$comercio_id, $titulo, $descripcion, $foto]);

    header("Location: index.php");
    exit;
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"></head>
<body style="padding-top:90px;">

<div class="container py-4">
<h3>Nueva Oferta</h3>

<form method="post" enctype="multipart/form-data" class="card p-3">

<input name="titulo" class="form-control mb-2" placeholder="Título" required>

<textarea name="descripcion" class="form-control mb-2" placeholder="Descripción"></textarea>

<label class="form-label">Foto:</label>
<input type="file" name="foto" class="form-control mb-3">

<button class="btn w-100 text-white" style="background:#6f42c1;">Guardar</button>

</form>
</div>

</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</html>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
