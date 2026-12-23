<?php
/**
 * admin.php — страница изменения адреса назначения (школы).
 * Координаты определяются автоматически через Nominatim.
 * Доступ: http://ваш-сайт/admin.php?key=ваш_секретный_ключ
 */

require_once __DIR__ . '/config.php';

$ADMIN_KEY = 'change-me-12345';
if ( ($_GET['key'] ?? '') !== $ADMIN_KEY ) {
    http_response_code( 403 );
    die( 'Access denied. Add ?key=your-secret-key to URL.' );
}

$settingsFile = __DIR__ . '/settings.json';

$settings = file_exists( $settingsFile )
    ? json_decode( file_get_contents( $settingsFile ), true )
    : [];
if ( ! is_array( $settings ) ) $settings = [];

$current = [
    'address' => $settings['address'] ?? SCHOOL_ADDRESS,
    'label'   => $settings['label']   ?? SCHOOL_LABEL,
    'lat'     => $settings['lat']     ?? SCHOOL_LAT,
    'lng'     => $settings['lng']     ?? SCHOOL_LNG,
];

function geocode_address( string $address ): ?array {
    $url = 'https://nominatim.openstreetmap.org/search?' . http_build_query( [
        'q'              => $address,
        'format'         => 'json',
        'limit'          => 1,
        'addressdetails' => 1,
        'viewbox'        => CITY_VIEWBOX,
        'bounded'        => 1,
    ] );

    $ch = curl_init( $url );
    curl_setopt_array( $ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERAGENT      => NOMINATIM_USER_AGENT,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_FOLLOWLOCATION => true,
    ] );
    $body = curl_exec( $ch );
    $code = curl_getinfo( $ch, CURLINFO_HTTP_CODE );
    curl_close( $ch );

    if ( $code !== 200 || $body === false ) {
        return null;
    }

    $data = json_decode( $body, true );
    if ( ! is_array( $data ) || empty( $data[0]['lat'] ) || empty( $data[0]['lon'] ) ) {
        return null;
    }

    return [
        'lat' => (float) $data[0]['lat'],
        'lng' => (float) $data[0]['lon'],
    ];
}

if ( $_SERVER['REQUEST_METHOD'] === 'POST' ) {
    $address = trim( $_POST['address'] ?? '' );
    $label   = trim( $_POST['label']   ?? '' );

    if ( $address === '' || $label === '' ) {
        $error = 'Заполните название и адрес.';
    } else {
        $coords = geocode_address( $address );

        if ( $coords === null ) {
            $error = 'Не удалось определить координаты по адресу. Проверьте адрес и попробуйте снова.';
        } else {
            $new = [
                'address' => $address,
                'label'   => $label,
                'lat'     => $coords['lat'],
                'lng'     => $coords['lng'],
            ];

            file_put_contents(
                $settingsFile,
                json_encode( $new, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE )
            );

            $current = $new;
            $success = 'Настройки сохранены. Координаты определены автоматически: '
                     . $coords['lat'] . ', ' . $coords['lng'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Настройки адреса назначения</title>
    <style>
        body { font-family: sans-serif; max-width: 600px; margin: 40px auto; padding: 0 16px; }
        label { display: block; margin: 12px 0 4px; font-weight: 600; }
        input[type="text"] {
            width: 100%; padding: 8px; box-sizing: border-box;
            border: 1px solid #ced4da; border-radius: 6px;
        }
        button {
            margin-top: 16px; padding: 10px 20px;
            background: #4dabf7; color: #fff; border: none;
            border-radius: 8px; font-size: 1rem; cursor: pointer;
        }
        .msg-success { color: #2b8a3e; margin-top: 12px; }
        .msg-error   { color: #c92a2a; margin-top: 12px; }
        .hint { font-size: 0.85rem; color: #868e96; margin-top: 20px; }
        .current { font-size: 0.85rem; color: #495057; margin-top: 8px; }
    </style>
</head>
<body>
    <h1>Настройки адреса назначения</h1>

    <?php if ( ! empty( $success ) ): ?>
        <p class="msg-success"><?= htmlspecialchars( $success ) ?></p>
    <?php endif; ?>
    <?php if ( ! empty( $error ) ): ?>
        <p class="msg-error"><?= htmlspecialchars( $error ) ?></p>
    <?php endif; ?>

    <p class="current">
        Текущие координаты: <strong><?= htmlspecialchars( (string) $current['lat'] ) ?></strong>,
        <strong><?= htmlspecialchars( (string) $current['lng'] ) ?></strong>
    </p>

    <form method="post">
        <label>Название (отображается на кнопке):</label>
        <input type="text" name="label" value="<?= htmlspecialchars( $current['label'] ) ?>" required>

        <label>Адрес (текст):</label>
        <input type="text" name="address" value="<?= htmlspecialchars( $current['address'] ) ?>" required>

        <button type="submit">Сохранить и определить координаты</button>
    </form>

    <p class="hint">
        Координаты определяются автоматически через Nominatim при сохранении.
        После сохранения обновите страницу с картой (Ctrl+F5), чтобы QR-код и кнопка
        использовали новые координаты.
    </p>
</body>
</html>