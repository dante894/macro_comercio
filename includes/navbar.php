<?php 
// --- SESIÓN ---
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// --- AVATAR POR DEFECTO ---
$avatar = "/MACRO_COMERCIO_V5/assents/img/Admin.png";

// --- TRAER CONEXIÓN PDO ---
if (!isset($pdo)) {
    $dbPath = __DIR__ . '/../config/db.php';
    if (file_exists($dbPath)) {
        require_once $dbPath;
    } else {
        error_log("navbar.php: No se encontró db.php");
        $pdo = null;
    }
}

// --- DATOS DE SESIÓN ---
$isLogged   = !empty($_SESSION['rol'] ?? '');
$tipo       = strtolower($_SESSION['rol'] ?? '');
$nombre     = $_SESSION['nombre'] ?? 'Usuario';
$emailUser  = $_SESSION['email'] ?? null;


// ============================================================
//   ⚡ MANEJO FIRMADO DEL AVATAR SEGÚN ROL
// ============================================================

if ($isLogged) {

    // --- ADMIN ---
    if ($tipo === 'admin') {
        $avatar = "/MACRO_COMERCIO_V5/assents/img/Admin.png";
    }

    // --- COMERCIO ---
    elseif ($tipo === 'comercio') {

        if ($emailUser && $pdo instanceof PDO) {
            try {
                $stmt = $pdo->prepare("SELECT logo FROM comercios WHERE email = ? LIMIT 1");
                $stmt->execute([$emailUser]);
                $c = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!empty($c['logo'])) {
                    $avatar = $c['logo']; // ruta ya guardada en BD
                } else {
                    $avatar = "/MACRO_COMERCIO_V5/assents/img/Admin.png";
                }

            } catch (Throwable $e) {
                error_log("navbar.php (comercio avatar): " . $e->getMessage());
                $avatar = "/MACRO_COMERCIO_V5/assents/img/Admin.png";
            }
        }
    }
}
?>

<!-- BOOTSTRAP -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
.market-navbar {
    background: #6f42c1;
    padding: 10px 0;
    box-shadow: 0 3px 20px rgba(0,0,0,0.2);
}

.market-logo img {
    width: 70px;
}

.market-actions .nav-link {
    color: white;
    font-size: 17px;
}

.market-actions .nav-link:hover {
    opacity: .8;
}

.avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    overflow: hidden;
    border: 2px solid #fff;
}

.avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.dropdown-menu {
    border: none;
    border-radius: 15px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.18);
}
</style>

<nav class="navbar navbar-expand-lg navbar-dark market-navbar fixed-top">
  <div class="container">

    <!-- LOGO PRINCIPAL -->
    <a class="navbar-brand market-logo" href="#">
      <img src="/MACRO_COMERCIO_V5/assents/img/logo_macro.png" alt="logo">
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="mainNav">

      <ul class="navbar-nav ms-auto market-actions d-flex align-items-center">

        <!-- SIN SESIÓN -->
        <?php if (!$isLogged): ?>
          <li class="nav-item">
            <a class="nav-link" href="/MACRO_COMERCIO_V5/public/login.php">
              <i class="fas fa-user"></i> Ingresar
            </a>
          </li>
        <?php endif; ?>


        <!-- LOGUEADO -->
        <?php if ($isLogged): ?>
        <li class="nav-item dropdown">

          <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" data-bs-toggle="dropdown">
            <div class="avatar me-2">
              <img src="<?= htmlspecialchars($avatar) ?>">
            </div>
            <?= htmlspecialchars($nombre) ?>
          </a>

          <ul class="dropdown-menu dropdown-menu-end">

            <!-- OPCIONES COMERCIO -->
            <?php if($tipo === 'comercio'): ?>
              <li><a class="dropdown-item" href="/MACRO_COMERCIO_V5/comercio/index.php">
                <i class="fas fa-home me-2"></i> Inicio Comercio
              </a></li>

              <li><a class="dropdown-item" href="/MACRO_COMERCIO_V5/comercio/agregar_oferta.php">
                <i class="fas fa-tag me-2"></i> Agregar Ofertas
              </a></li>

              <li><a class="dropdown-item" href="/MACRO_COMERCIO_V5/comercio/cambiar_clave.php">
                <i class="fas fa-key me-2"></i> Cambiar Clave
              </a></li>

              <li><hr class="dropdown-divider"></li>
            <?php endif; ?>


            <!-- OPCIONES ADMIN -->
            <?php if($tipo === 'admin'): ?>
              <li><a class="dropdown-item" href="/MACRO_COMERCIO_V5/admin/index.php">
                <i class="fas fa-home me-2"></i> Inicio Admin
              </a></li>

              <li><a class="dropdown-item" href="/MACRO_COMERCIO_V5/admin/agregar_comercio.php">
                <i class="fas fa-store me-2"></i> Agregar Comercio
              </a></li>

              <li><a class="dropdown-item" href="/MACRO_COMERCIO_V5/admin/change_admin_pass.php">
                <i class="fas fa-key me-2"></i> Cambiar Clave
              </a></li>

              <li><hr class="dropdown-divider"></li>
            <?php endif; ?>


            <!-- CERRAR SESIÓN -->
            <li>
              <a class="dropdown-item text-danger" href="/MACRO_COMERCIO_V5/public/logout.php">
                <i class="fas fa-sign-out-alt me-2"></i> Cerrar sesión
              </a>
            </li>

          </ul>
        </li>
        <?php endif; ?>

      </ul>

    </div>
  </div>
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
