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

// Obtener comercio para borrar logo físico si existe
$stmt = $pdo->prepare("SELECT logo FROM comercios WHERE id = ?");
$stmt->execute([$id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if ($row) {
    // Borrar logo del servidor si existe
    if (!empty($row['logo']) && file_exists($_SERVER['DOCUMENT_ROOT'] . $row['logo'])) {
        unlink($_SERVER['DOCUMENT_ROOT'] . $row['logo']);
    }

    // Borrar registro
    $del = $pdo->prepare("DELETE FROM comercios WHERE id = ?");
    $del->execute([$id]);
}

// Redirigir
header("Location: index.php");
exit;
