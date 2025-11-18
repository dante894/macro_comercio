<?php 
include_once __DIR__ . '/../config/db.php';

/* =====================================================
   TRAER COMERCIOS Y SUS OFERTAS
===================================================== */
$stmt = $pdo->query("
    SELECT id, nombre, rubro, direccion, horario, email, logo, lat, lng 
    FROM comercios ORDER BY id DESC
");
$comercios = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Traer ofertas por comercio
$ofertasStmt = $pdo->prepare("
    SELECT id, titulo, descripcion, foto, vistas 
    FROM ofertas 
    WHERE comercio_id = ?
    ORDER BY vistas DESC
");

$locales = [];
$rubros_unicos = [];

foreach ($comercios as $c) {

    // ofertas
    $ofertasStmt->execute([$c['id']]);
    $ofertas = $ofertasStmt->fetchAll(PDO::FETCH_ASSOC);

    // registrar rubros únicos
    if (!in_array($c['rubro'], $rubros_unicos)) {
        $rubros_unicos[] = $c['rubro'];
    }

    // normalizar logo
    $logo = (!empty($c['logo']) ? $c['logo'] : '/MACRO_COMERCIO_V5/assents/img/usuario.png');

    $locales[] = [
        'id'        => $c['id'],
        'nombre'    => $c['nombre'],
        'rubro'     => $c['rubro'],
        'direccion' => $c['direccion'],
        'horario'   => $c['horario'],
        'email'     => $c['email'],
        'logo'      => $logo,
        'lat'       => $c['lat'],
        'lng'       => $c['lng'],
        'ofertas'   => $ofertas
    ];
}

// JSON para JS
$json_locales = json_encode($locales, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
?>

<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Macro Comercios</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<!-- 🔥 SWIPER CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/>

<style>
/* ================== MAP & POPUPS ================== */
#mapaModal { width:100%; height:500px; border-radius:8px; }
.store-pin {
    width: 48px; height: 48px;
    border-radius: 8px;
    background-size: cover;
    background-position: center;
    border: 3px solid #fff;
    box-shadow: 0 2px 8px rgba(0,0,0,0.25);
}
.popup-card img { width:90px; height:60px; object-fit:cover; border-radius:6px; }
.swiper-slide img { width:100%; height:90px; object-fit:cover; border-radius:6px; }
.oferta-title { font-weight:600; font-size:0.85rem; }
.oferta-desc { font-size:0.75rem; }
/* ================== BANNER ================== */
.banner-welcome {
    background: linear-gradient(135deg,#4984beaa,#4f7091dd), url('/MACRO_COMERCIO_V5/assents/img/banner.webp');
    background-size: cover; background-position:center;
    color:#fff; border-radius:1rem; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,0.2);
}
/* ================== CLIMA ================== */
#climaBox {
    position:fixed; top:50%; right:20px;
    transform: translateY(-50%);
    width:240px; padding:15px;
    background:#ffffffdd; backdrop-filter:blur(6px);
    border-radius:16px; border:1px solid #ddd;
    box-shadow:0 6px 15px rgba(0,0,0,0.25);
    font-family:sans-serif; z-index:999999;
}
</style>
</head>

<body class="bg-light">

<div class="container py-4">
    <!-- ⭐ BANNER DE BIENVENIDA ⭐ -->
    <div class="banner-welcome p-5 mb-4">
        <h1 class="fw-bold mb-2">¡Bienvenido a Macro Comercios! 👋</h1>
        <p class="fs-5 mb-0">
            Explorá negocios cercanos, filtrá por rubro y descubrí ofertas exclusivas
            en un mapa interactivo fácil de usar.
        </p>
    </div>

    <!-- FILTRO POR RUBRO -->
    <div class="mb-3">
        <label class="form-label">Elija el rubro:</label>
        <select id="selectRubro" class="form-select" style="max-width:300px;">
            <option value="">Todos</option>
            <?php foreach($rubros_unicos as $r): ?>
                <option value="<?= htmlspecialchars($r) ?>"><?= htmlspecialchars($r) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <!-- BOTÓN PARA MOSTRAR EL MODAL -->
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalMapa">
        Ver mapa de comercios
    </button>
</div>

<!-- ========================= -->
<!--        MODAL MAPA         -->
<!-- ========================= -->
<div class="modal fade" id="modalMapa" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">

      <div class="modal-header">
        <h5 class="modal-title">Mapa de Comercios</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
         <div id="mapaModal"></div>
      </div>

      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
      </div>

    </div>
  </div>
</div>

<!-- ========================= -->
<!--        CLIMA BOX         -->
<!-- ========================= -->
<div id="climaBox">
    <h5 style="margin:0 0 6px 0; font-size:18px; font-weight:700; text-align:center;">🌤️ Clima</h5>
    <div id="climaContenido" style="text-align:center;">Cargando clima...</div>
</div>

<!-- ========================= -->
<!--        SCRIPTS           -->
<!-- ========================= -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>

<script>
// Datos desde PHP
const locales = <?= $json_locales ?>;

let mapa;
let markers = [];

function makeImageIcon(url){
    const safe = String(url).replace(/'/g, "\\'");
    return L.divIcon({
        className:'',
        html:`<div class="store-pin" style="background-image:url('${safe}')"></div>`,
        iconSize:[48,48],
        iconAnchor:[24,48],
        popupAnchor:[0,-38]
    });
}

function buildPopup(local) {

    // Logo seguro
    const logo = local.logo
        ? local.logo
        : "/MACRO_COMERCIO_V5/assents/img/usuario.png";

    // Construir slides
    let slides = "";
    local.ofertas.forEach(o => {
        const foto = o.foto
            ? `/MACRO_COMERCIO_V5/uploads/ofertas/${o.foto}`
            : '/MACRO_COMERCIO_V5/assents/img/usuario.png';

        slides += `
            <div class="swiper-slide">
                <img src="${foto}" style="width:100%;height:120px;object-fit:cover;border-radius:6px;">
                <div class="fw-bold mt-1" style="font-size:14px;">${o.titulo}</div>
                <div class="text-muted" style="font-size:12px;">
                    ${o.descripcion.substring(0, 60)}...
                </div>
            </div>
        `;
    });

    if (slides === "") {
        slides = `<p class="text-muted small">Sin ofertas por ahora…</p>`;
    }

    return `
        <div style="width:270px; font-family: sans-serif;">
            
            <!-- Info del comercio -->
            <div style="display:flex; align-items:center; margin-bottom:10px;">
                <img src="${logo}" style="width:55px;height:55px;border-radius:12px;object-fit:cover;margin-right:10px;">
                <div>
                    <div style="font-size:1rem; font-weight:700;">${local.nombre}</div>
                    <div style="font-size:0.8rem; opacity:0.7;">${local.rubro}</div>
                </div>
            </div>

            <div style="font-size:0.85rem; margin-bottom:8px;">
                <strong>📍 Dirección:</strong> ${local.direccion}<br>
                <strong>⏰ Horario:</strong> ${local.horario}<br>
            </div>

            <hr style="margin:8px 0;">

            <!-- Slider de ofertas -->
            <div class="swiper swiperOfertas">
                <div class="swiper-wrapper">
                    ${slides}
                </div>
                <div class="swiper-pagination"></div>
            </div>

        </div>
    `;
}



document.getElementById('modalMapa').addEventListener('shown.bs.modal', function () {
    if(!mapa){
        mapa = L.map('mapaModal').setView([-31.6333,-60.7],13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution:'© OpenStreetMap'}).addTo(mapa);
        renderMarkers();
    }
});

function renderMarkers(){
    markers.forEach(m=>mapa.removeLayer(m));
    markers = [];

    const rubroSeleccionado = document.getElementById("selectRubro").value;

    locales.forEach(local=>{
        if(rubroSeleccionado && local.rubro!==rubroSeleccionado) return;
        if(!local.lat||!local.lng) return;

        const icon = makeImageIcon(local.logo);
        const marker = L.marker([local.lat, local.lng], {icon}).addTo(mapa).bindPopup(buildPopup(local));

        marker.on('popupopen', () => {
    setTimeout(() => {

        // destruir sliders anteriores del popup
        document.querySelectorAll('.swiperOfertas').forEach(el => {
            if (el.swiper) el.swiper.destroy(true, true);
        });

        // recrear slider cuando popup ya está visible
        new Swiper('.swiperOfertas', {
            pagination: { el: '.swiper-pagination' },
            loop: true,
            spaceBetween: 10,
        });

    }, 350); // esta es la clave
});
        markers.push(marker);
    });

    if(markers.length>0){
        try { mapa.fitBounds(L.featureGroup(markers).getBounds().pad(0.3)); } catch(e){}
    }
}

document.getElementById("selectRubro").addEventListener("change",()=>{if(mapa) renderMarkers();});

// ========================= CLIMA =========================
async function cargarClima(){
    const climaBox = document.getElementById("climaContenido");
    climaBox.innerHTML = "Cargando clima...";
    try{
        const lat = -31.63;
        const lon = -60.70;
        const res = await fetch(`https://api.open-meteo.com/v1/forecast?latitude=${lat}&longitude=${lon}&current_weather=true`);
        const data = await res.json();

        if(!data.current_weather){ climaBox.innerHTML="No hay datos de clima"; return; }

        const c = data.current_weather;
        const iconos = {0:"☀️",1:"🌤️",2:"⛅",3:"☁️",45:"🌫️",48:"🌫️",51:"🌦️",61:"🌧️",63:"🌧️",65:"🌧️",71:"❄️",80:"🌦️",95:"⛈️",99:"🌩️"};
        const estados={0:"Despejado",1:"Mayormente claro",2:"Parcialmente nublado",3:"Nublado",45:"Niebla",48:"Niebla con escarcha",51:"Llovizna ligera",61:"Lluvia leve",63:"Lluvia",65:"Lluvia fuerte",71:"Nieve",80:"Chaparrones",95:"Tormentas",99:"Tormenta fuerte"};

        const icono = iconos[c.weathercode] ?? "🌡️";
        const estado = estados[c.weathercode] ?? "—";

        climaBox.innerHTML=`
            <div style="font-size:32px; font-weight:700;">${icono} ${c.temperature}°C</div>
            <div style="margin-top:4px;">${estado}</div>
            <div style="font-size:13px; margin-top:8px; opacity:0.7;">Viento: ${c.windspeed} km/h</div>
        `;
    } catch(e){ climaBox.innerHTML="Error cargando clima"; console.error(e); }
}

cargarClima();
setInterval(cargarClima,10*60*1000);
</script>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
