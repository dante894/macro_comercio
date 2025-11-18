<?php
// admin/agregar_comercio.php
include_once __DIR__ . '/../includes/navbar.php';
include_once __DIR__ . '/../config/db.php';

// Asegurarse de sesión activa y rol admin
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (!isset($_SESSION['rol']) || strtolower(trim((string)$_SESSION['rol'])) !== 'admin') {
    header('Location: /MACRO_COMERCIO_V5/public/login.php');
    exit;
}

$error = '';
$maxFileSize = 10 * 1024 * 1024; // 10 MB
$maxDim = 1200; // máxima dimensión (px) para ancho/alto al reducir la imagen
$jpegQuality = 85; // calidad JPEG
$webpQuality = 80; // calidad WebP
$pngCompression = 6; // 0 (no compresión) - 9 (máxima compresión)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Recibir campos
        $nombre = trim($_POST['nombre'] ?? '');
        $rubro = trim($_POST['rubro'] ?? '');
        $direccion = trim($_POST['direccion'] ?? '');
        $horario = trim($_POST['horario'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $lat = trim($_POST['lat'] ?? '') ?: null;
        $lng = trim($_POST['lng'] ?? '') ?: null;

        // Validaciones básicas
        if ($nombre === '') {
            throw new Exception('El nombre es requerido.');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('El email no tiene un formato válido.');
        }

        // --- Procesamiento de imagen con fallback: Imagick -> GD -> mover sin procesar ---
        $logoPath = null;
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['logo'];

            if ($file['error'] !== UPLOAD_ERR_OK) {
                throw new Exception('Error al subir el archivo. Código: ' . $file['error']);
            }

            if ($file['size'] > $maxFileSize) {
                throw new Exception('El archivo es demasiado grande. Máx 10MB.');
            }

            // Detectar MIME
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/gif'  => 'gif',
                'image/webp' => 'webp'
            ];
            if (!isset($allowed[$mime])) {
                throw new Exception('Tipo de archivo no permitido. Solo imágenes JPEG/PNG/GIF/WEBP.');
            }

            $ext = $allowed[$mime];
            $uploadDir = __DIR__ . '/../uploads/comercios/';
            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                throw new Exception('No se pudo crear el directorio de uploads.');
            }

            // 1) Intentar con Imagick (si está disponible)
            if (class_exists('Imagick')) {
                try {
                    $img = new Imagick($file['tmp_name']);
                    // Evitar rotaciones EXIF inesperadas
                    if (method_exists($img, 'setImageOrientation')) {
                        @$img->setImageOrientation(Imagick::ORIENTATION_UNDEFINED);
                    }
                    $img->thumbnailImage($maxDim, $maxDim, true, true);
                    $safeName = uniqid('logo_') . '.' . $ext;
                    $dest = $uploadDir . $safeName;
                    // Si formato webp no soportado por Imagick en el build, escribir con ext original
                    $img->setImageCompressionQuality($jpegQuality);
                    $img->writeImage($dest);
                    $img->clear();
                    $img->destroy();
                    $logoPath = '/MACRO_COMERCIO_V5/uploads/comercios/' . $safeName;
                } catch (Throwable $e) {
                    // si falla Imagick, caemos al siguiente método
                    error_log('Imagick fallo: ' . $e->getMessage());
                }
            }

            // 2) Si no se creó $logoPath, intentar con GD si funciones están presentes
            if ($logoPath === null) {
                $gd_ok = function_exists('imagecreatetruecolor') &&
                    ( (function_exists('imagecreatefromjpeg') && function_exists('imagejpeg')) ||
                      (function_exists('imagecreatefrompng')  && function_exists('imagepng')) ||
                      (function_exists('imagecreatefromgif')  && function_exists('imagegif')) ||
                      (function_exists('imagecreatefromwebp') && function_exists('imagewebp')) );

                if ($gd_ok) {
                    $orig = @getimagesize($file['tmp_name']);
                    if ($orig === false) throw new Exception('No se pudo leer la imagen subida.');
                    list($width, $height) = $orig;
                    $ratio = $width / $height;
                    $newWidth = $width; $newHeight = $height;
                    if ($width > $maxDim || $height > $maxDim) {
                        if ($ratio >= 1) { $newWidth = $maxDim; $newHeight = intval($maxDim / $ratio); }
                        else { $newHeight = $maxDim; $newWidth = intval($maxDim * $ratio); }
                    }

                    switch ($mime) {
                        case 'image/jpeg': $srcImg = imagecreatefromjpeg($file['tmp_name']); break;
                        case 'image/png':  $srcImg = imagecreatefrompng($file['tmp_name']); break;
                        case 'image/gif':  $srcImg = imagecreatefromgif($file['tmp_name']); break;
                        case 'image/webp': $srcImg = imagecreatefromwebp($file['tmp_name']); break;
                        default: $srcImg = false;
                    }
                    if (!$srcImg) {
                        throw new Exception('No se pudo crear la imagen fuente con GD.');
                    }

                    $dstImg = imagecreatetruecolor($newWidth, $newHeight);
                    if (in_array($mime, ['image/png', 'image/gif'])) {
                        imagecolortransparent($dstImg, imagecolorallocatealpha($dstImg, 0, 0, 0, 127));
                        imagealphablending($dstImg, false);
                        imagesavealpha($dstImg, true);
                    }

                    if (!imagecopyresampled($dstImg, $srcImg, 0,0,0,0, $newWidth,$newHeight, $width,$height)) {
                        imagedestroy($srcImg); imagedestroy($dstImg);
                        throw new Exception('Error al redimensionar la imagen con GD.');
                    }

                    $safeName = uniqid('logo_') . '.' . $ext;
                    $dest = $uploadDir . $safeName;

                    if ($mime === 'image/jpeg') {
                        imagejpeg($dstImg, $dest, $jpegQuality);
                    } elseif ($mime === 'image/png') {
                        imagepng($dstImg, $dest, $pngCompression);
                    } elseif ($mime === 'image/gif') {
                        imagegif($dstImg, $dest);
                    } elseif ($mime === 'image/webp' && function_exists('imagewebp')) {
                        imagewebp($dstImg, $dest, $webpQuality);
                    } else {
                        // fallback guardar JPEG
                        imagejpeg($dstImg, $dest, $jpegQuality);
                    }

                    imagedestroy($srcImg);
                    imagedestroy($dstImg);

                    $logoPath = '/MACRO_COMERCIO_V5/uploads/comercios/' . $safeName;
                }
            }

            // 3) Si no se pudo con Imagick ni GD, guardar el archivo tal cual (fallback)
            if ($logoPath === null) {
                $safeName = uniqid('logo_') . '.' . $ext;
                $dest = $uploadDir . $safeName;
                if (!move_uploaded_file($file['tmp_name'], $dest)) {
                    throw new Exception('No se pudo guardar la imagen en el servidor (fallback).');
                }
                $logoPath = '/MACRO_COMERCIO_V5/uploads/comercios/' . $safeName;
                error_log('Aviso: GD/Imagick no disponibles. La imagen fue guardada sin redimensionar.');
            }
        } // fin procesar logo

        // Insertar en BD con los campos que tenés: id, nombre, rubro, horario, email, logo, lat, lng
        $sql = 'INSERT INTO comercios (nombre, rubro,direccion, horario, email, logo, lat, lng)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $nombre,
            $rubro,
            $direccion,
            $horario,
            $email,
            $logoPath,
            $lat,
            $lng
        ]);

        header('Location: index.php');
        exit;
    } catch (Throwable $e) {
        error_log('Error al crear comercio: ' . $e->getMessage());
        $error = 'Ocurrió un error al crear el comercio: ' . $e->getMessage();
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Nuevo Comercio</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="padding-top:90px;">
<div class="container py-4">
  <h3>Nuevo Comercio</h3>

  <?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>

  <form method="post" class="card p-4" enctype="multipart/form-data">
    <div class="mb-2">
      <input name="nombre" class="form-control" placeholder="Nombre" required value="<?= htmlspecialchars($_POST['nombre'] ?? '', ENT_QUOTES) ?>">
    </div>

    <div class="mb-2">
      <input name="rubro" class="form-control" placeholder="Rubro" value="<?= htmlspecialchars($_POST['rubro'] ?? '', ENT_QUOTES) ?>">
    </div>
    <div class="mb-2">
      <input name="direccion" class="form-control" placeholder="Direccion" value="<?= htmlspecialchars($_POST['direccion'] ?? '', ENT_QUOTES) ?>">
    </div>

    <div class="mb-2">
      <input name="horario" class="form-control" placeholder="Horario" value="<?= htmlspecialchars($_POST['horario'] ?? '', ENT_QUOTES) ?>">
    </div>

    <div class="mb-2">
      <input name="email" type="email" class="form-control" placeholder="Email (opcional)" value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES) ?>">
    </div>

    <div class="row mb-2">
      <div class="col">
        <input name="lat" class="form-control" placeholder="Lat" value="<?= htmlspecialchars($_POST['lat'] ?? '', ENT_QUOTES) ?>">
      </div>
      <div class="col">
        <input name="lng" class="form-control" placeholder="Lng" value="<?= htmlspecialchars($_POST['lng'] ?? '', ENT_QUOTES) ?>">
      </div>
    </div>

    <div class="mb-3">
      <label class="form-label">Logo / Imagen (opcional)</label>
      <input name="logo" type="file" class="form-control" accept="image/*">
      <small class="form-text text-muted">Solo imágenes JPG/PNG/GIF/WEBP. Máx 10MB. Si GD/Imagick no está disponible, la imagen se guardará sin redimensionar.</small>
    </div>

    <button class="btn w-100 text-white" style="background:#6f42c1;">Guardar</button>
  </form>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>