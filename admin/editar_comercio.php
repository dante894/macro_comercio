<?php 
include_once __DIR__ . '/../includes/navbar.php';
include_once __DIR__ . '/../config/db.php';

// Solo admin
if (!isset($_SESSION['rol']) || strtolower($_SESSION['rol']) !== 'admin') {
    header("Location: /MACRO_COMERCIO_V5/public/login.php");
    exit;
}

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: comercios_admin.php");
    exit;
}

// Obtener datos actuales
$stmt = $pdo->prepare("SELECT * FROM comercios WHERE id = ?");
$stmt->execute([$id]);
$c = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$c) {
    echo "Comercio no encontrado.";
    exit;
}

$error = "";
$ok = "";

// Guardar cambios
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = $_POST['nombre'];
    $rubro = $_POST['rubro'];
    $direccion = $_POST['direccion'];
    $email = $_POST['email'];
    $horario = $_POST['horario'];
    $lat = $_POST['lat'];
    $lng = $_POST['lng'];

    $logo_path = $c['logo']; // mantener si no sube otro

    // Si sube un logo nuevo
    if (!empty($_FILES['logo']['name'])) {
        $file = $_FILES['logo'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ["jpg", "jpeg", "png", "gif", "webp"];

        if (in_array($ext, $allowed)) {

            $newName = uniqid("logo_") . "." . $ext;
            $uploadPath = "/MACRO_COMERCIO_V5/uploads/comercios/" . $newName;
            $fullPath = $_SERVER["DOCUMENT_ROOT"] . $uploadPath;

            if (move_uploaded_file($file["tmp_name"], $fullPath)) {

                // borrar logo viejo
                if (!empty($c['logo']) && file_exists($_SERVER['DOCUMENT_ROOT'] . $c['logo'])) {
                    unlink($_SERVER['DOCUMENT_ROOT'] . $c['logo']);
                }

                $logo_path = $uploadPath;
            }
        } else {
            $error = "Formato de imagen inválido.";
        }
    }

    // --- SOLO UPDATE, NO INSERT ---
    $up = $pdo->prepare("
        UPDATE comercios
        SET nombre=?, rubro=?, direccion=?, horario=?, email=?, logo=?, lat=?, lng=?
        WHERE id=?
    ");

    $up->execute([
        $nombre,
        $rubro,
        $direccion,
        $horario,
        $email,
        $logo_path,
        $lat,
        $lng,
        $id
    ]);

    $ok = "Comercio actualizado correctamente.";

    // Refrescar datos
    $stmt = $pdo->prepare("SELECT * FROM comercios WHERE id = ?");
    $stmt->execute([$id]);
    $c = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Editar Comercio</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="padding-top:90px; padding-bottom:110px;">
<div class="container mt-4">

  <h3>Editar Comercio</h3>

  <?php if ($error): ?>
      <div class="alert alert-danger"><?= $error ?></div>
  <?php endif; ?>

  <?php if ($ok): ?>
      <div class="alert alert-success"><?= $ok ?></div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data" class="card p-4">

    <label>Nombre</label>
    <input class="form-control mb-2" name="nombre" value="<?= htmlspecialchars($c['nombre']) ?>">

    <label>Rubro</label>
    <input class="form-control mb-2" name="rubro" value="<?= htmlspecialchars($c['rubro']) ?>">

    <label>Dirección</label>
    <input class="form-control mb-2" name="direccion" value="<?= htmlspecialchars($c['direccion']) ?>">

    <label>Email</label>
    <input class="form-control mb-2" name="email" value="<?= htmlspecialchars($c['email']) ?>">

    <label>Horario</label>
    <input class="form-control mb-2" name="horario" value="<?= htmlspecialchars($c['horario']) ?>">

    <div class="row mb-2">
      <div class="col">
        <label>Lat</label>
        <input class="form-control" name="lat" value="<?= htmlspecialchars($c['lat']) ?>">
      </div>
      <div class="col">
        <label>Lng</label>
        <input class="form-control" name="lng" value="<?= htmlspecialchars($c['lng']) ?>">
      </div>
    </div>

    <label>Logo actual:</label><br>
    <?php if ($c['logo']): ?>
      <img src="<?= htmlspecialchars($c['logo']) ?>" width="120" class="mb-2 rounded">
    <?php else: ?>
      <p><i>No hay logo cargado</i></p>
    <?php endif; ?>

    <label class="mt-2">Cambiar logo</label>
    <input type="file" name="logo" class="form-control mb-3" accept="image/*">

    <button class="btn text-white" style="background:#6f42c1;">Guardar cambios</button>
  </form>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
