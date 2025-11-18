<?php
session_start();
include_once __DIR__ . '/../config/db.php';

if($_SESSION['rol'] !== 'comercio'){
    header("Location: ../public/login.php");
    exit;
}

$email = $_SESSION['email'];

$stmt = $pdo->prepare("SELECT id FROM comercios WHERE email = ?");
$stmt->execute([$email]);
$comercio = $stmt->fetch();

if(!$comercio){ die("Comercio no encontrado"); }

$comercio_id = $comercio['id'];

$id = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("DELETE FROM ofertas WHERE id=? AND comercio_id=?");
$stmt->execute([$id, $comercio_id]);

header("Location: index.php");
exit;
?>