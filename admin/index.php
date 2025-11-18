<?php
include_once __DIR__ . '/../includes/navbar.php';
include_once __DIR__ . '/../config/db.php';

// Solo admin
if (!isset($_SESSION['rol']) || strtolower(trim((string)$_SESSION['rol'])) !== 'admin') {
    header('Location: /MACRO_COMERCIO_V5/public/login.php');
    exit;
}

// Filtro
$rubroFiltro = $_GET['rubro'] ?? "";

// Obtener lista de rubros únicos para llenar el select
$rubrosStmt = $pdo->query("SELECT DISTINCT rubro FROM comercios ORDER BY rubro ASC");
$listaRubros = $rubrosStmt->fetchAll(PDO::FETCH_COLUMN);

// Cargar comercios filtrados
if ($rubroFiltro && $rubroFiltro !== "todos") {
    $stmt = $pdo->prepare("SELECT * FROM comercios WHERE rubro = ? ORDER BY id DESC");
    $stmt->execute([$rubroFiltro]);
} else {
    $stmt = $pdo->query("SELECT * FROM comercios ORDER BY id DESC");
}
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Comercios - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
      .logo-thumb {
        width: 96px;
        height: 64px;
        object-fit: cover;
        border-radius: 6px;
        border: 1px solid #e6e6e6;
      }
      .table-wrap { padding-top: 90px; }
    </style>
</head>
<body>
<div class="container table-wrap">

  <h3 class="mb-3">Listado de Comercios</h3>

  <!-- FILTRO POR RUBRO -->
  <form method="get" class="card p-3 mb-3">
      <label class="fw-bold">Filtrar por rubro:</label>
      <div class="row">
          <div class="col-md-6">
              <select name="rubro" class="form-select" onchange="this.form.submit()">
                  <option value="todos">Todos</option>

                  <?php foreach ($listaRubros as $rub): ?>
                      <option value="<?= htmlspecialchars($rub) ?>" 
                          <?= ($rubroFiltro === $rub) ? 'selected' : '' ?>>
                          <?= htmlspecialchars($rub) ?>
                      </option>
                  <?php endforeach; ?>
              </select>
          </div>
      </div>
  </form>

  <div class="table-responsive">
    <table class="table table-striped align-middle">

      <thead class="table-dark">
        <tr>
          <th>Logo</th>
          <th>Nombre</th>
          <th>Rubro</th>
          <th>Dirección</th>
          <th>Email</th>
          <th>Horario</th>
          <th>Lat / Lng</th>
          <th>Acciones</th>
        </tr>
      </thead>

      <tbody>
      <?php foreach ($rows as $r): ?>
        <?php
          $logo = $r['logo'] ?? '';
          $logoUrl = (trim($logo) !== '' && strtoupper($logo) !== 'NULL')
                    ? $logo
                    : '/MACRO_COMERCIO_V5/assets/img/usuario.png';
        ?>
        <tr>
          <td style="width:110px;">
            <a href="<?= htmlspecialchars($logoUrl) ?>" target="_blank">
              <img src="<?= htmlspecialchars($logoUrl) ?>" class="logo-thumb">
            </a>
          </td>

          <td><?= htmlspecialchars($r['nombre']) ?></td>
          <td><?= htmlspecialchars($r['rubro']) ?></td>
          <td><?= htmlspecialchars($r['direccion']) ?></td>
          <td><?= htmlspecialchars($r['email']) ?></td>
          <td><?= htmlspecialchars($r['horario']) ?></td>
          <td><?= htmlspecialchars($r['lat']) ?> / <?= htmlspecialchars($r['lng']) ?></td>

          <td>
            <a href="/MACRO_COMERCIO_V5/admin/editar_comercio.php?id=<?= $r['id'] ?>" 
               class="btn btn-sm btn-warning">
               <i class="fas fa-edit"></i> Editar
            </a>

            <a href="/MACRO_COMERCIO_V5/admin/eliminar_comercio.php?id=<?= $r['id'] ?>"
               class="btn btn-sm btn-danger"
               onclick="return confirm('¿Seguro que querés eliminar este comercio? Esta acción no se puede deshacer.');">
               <i class="fas fa-trash"></i> Eliminar
            </a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>

    </table>
  </div>
</div>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
