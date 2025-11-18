<?php
session_start();
include_once __DIR__ . '/../config/db.php';

$rubro_val = isset($_GET['rubro']) ? $_GET['rubro'] : '';

$rubros = [];
$res = $pdo->query("SELECT DISTINCT rubro FROM comercios WHERE rubro<>''");
while($rw = $res->fetch(PDO::FETCH_ASSOC)) $rubros[] = $rw['rubro'];

if($rubro_val!=='') {
    $stmt = $pdo->prepare("SELECT o.*, c.nombre AS local_nombre, c.lat, c.lng, c.rubro as local_rubro, c.horario, c.logo FROM ofertas o JOIN comercios c ON o.comercio_id = c.id WHERE c.rubro = ? ORDER BY o.vistas DESC");
    $stmt->execute([$rubro_val]);
} else {
    $stmt = $pdo->query("SELECT o.*, c.nombre AS local_nombre, c.lat, c.lng, c.rubro as local_rubro, c.horario, c.logo FROM ofertas o JOIN comercios c ON o.comercio_id = c.id ORDER BY o.vistas DESC");
}
$html = '';
$local_map = [];
while($o = $stmt->fetch(PDO::FETCH_ASSOC)){
  $img = $o['foto'] ? $o['foto'] : '/MACRO_COMERCIO_V5/assets/img/default.png';
  $html .= '<div class="card mb-3"><div class="row g-0"><div class="col-4"><img src="'.htmlspecialchars($img).'" class="img-fluid" style="height:100%;object-fit:cover"></div><div class="col-8"><div class="card-body"><h5>'.htmlspecialchars($o['titulo']).'</h5><p class="small">'.htmlspecialchars($o['descripcion']).'</p><p class="small text-muted">Local: '.htmlspecialchars($o['local_nombre']).' | Rubro: '.htmlspecialchars($o['local_rubro']).'</p><p class="small text-muted">Vistas: '.intval($o['vistas']).'</p></div></div></div></div>';
  $key = $o['comercio_id'];
  if(!isset($local_map[$key])){
    $local_map[$key] = [
      'id'=>$key,
      'nombre'=>$o['local_nombre'],
      'lat'=>$o['lat'],
      'lng'=>$o['lng'],
      'rubro'=>$o['local_rubro'],
      'horarios'=>$o['horario'],
      'logo'=>$o['logo'] ? $o['logo'] : '/MACRO_COMERCIO_V5/assets/img/default.png',
      'ofertas_count'=>1
    ];
  } else {
    $local_map[$key]['ofertas_count']++;
  }
}
echo json_encode(['html'=>$html,'locales'=>array_values($local_map),'rubros'=>$rubros]);
?>