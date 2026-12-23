<?php
require_once __DIR__ . '/config.php';

$settingsFile = __DIR__ . '/settings.json';
$settings = file_exists( $settingsFile )
    ? json_decode( file_get_contents( $settingsFile ), true )
    : [];
if ( ! is_array( $settings ) ) $settings = [];

$schoolLat     = $settings['lat']     ?? SCHOOL_LAT;
$schoolLng     = $settings['lng']     ?? SCHOOL_LNG;
$schoolAddress = $settings['address'] ?? SCHOOL_ADDRESS;
$schoolLabel   = $settings['label']   ?? SCHOOL_LABEL;

$jsConfig = [
    'proxyUrl'  => 'proxy.php',
    'maxBounds' => CITY_MAXBOUNDS,
    'center'    => CITY_CENTER,
    'minZoom'   => CITY_MIN_ZOOM,
    'schoolLat' => (float) $schoolLat,
    'schoolLng' => (float) $schoolLng,
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Карта и маршруты — Петропавловск</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <?php include __DIR__ . '/templates/map-display.php'; ?>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
    <script>
        window.mapSiteConfig = <?= json_encode( $jsConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ?>;
    </script>
    <script src="assets/script.js"></script>
    <p class="admin-link">
    <a href="admin.php?key=change-me-12345" target="_blank">⚙️ Настройки адреса</a>
</p>
</body>
</html>
