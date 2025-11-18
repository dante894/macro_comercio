<?php
require_once __DIR__ . '/../config/db.php'; // Conexión a la base de datos

// Solo permitir crear admin si no existe
$stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE rol = 'admin'");
$stmt->execute();
$existe = $stmt->fetchColumn();

if ($existe > 0) {
    die("⚠️ Ya existe un administrador. Si querés cambiar la clave, usá change_admin_pass.php");
}
else{
    // Datos del nuevo admin (podés cambiarlos si querés)
    $nombre_admin = "Administrador";
    $email_admin = "admin@macrocomercios.com";
    $password_admin = "admin123"; // clave inicial (se encripta abajo)
    $hashed = password_hash($password_admin, PASSWORD_BCRYPT);

    // Crear el usuario administrador
    $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, email, password, rol) VALUES (?, ?, ?, 'admin')");
    $stmt->execute([$nombre_admin, $email_admin, $hashed]);

    echo "<h3>✅ Administrador creado con éxito</h3>";
    echo "<p><strong>Email:</strong> $email_admin</p>";
    echo "<p><strong>Contraseña:</strong> $password_admin</p>";
    echo "<p>Podés iniciar sesión en: <a href='../login.php'>login.php</a></p>";
}
?>
