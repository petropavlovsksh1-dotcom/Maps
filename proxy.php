<?php
require_once __DIR__ . '/config.php';

header( 'Content-Type: application/json; charset=utf-8' );

if ( $_SERVER['REQUEST_METHOD'] !== 'GET' ) {
    http_response_code( 405 );
    echo json_encode( [ 'error' => 'Method not allowed' ] );
    exit;
}

$service = $_GET['service'] ?? '';
$query   = $_GET['q'] ?? '';

function http_get( string $url, string $userAgent, int $timeout = 10 ): array {
    $ch = curl_init( $url );
    curl_setopt_array( $ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERAGENT      => $userAgent,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_FOLLOWLOCATION => true,
    ] );
    $body = curl_exec( $ch );
    $code = curl_getinfo( $ch, CURLINFO_HTTP_CODE );
    $err  = curl_error( $ch );
    curl_close( $ch );

    if ( $body === false ) {
        return [ 'ok' => false, 'code' => 0, 'body' => null, 'error' => $err ];
    }

    return [ 'ok' => $code === 200, 'code' => $code, 'body' => $body, 'error' => null ];
}

if ( $service === 'geocode' ) {
    if ( empty( $query ) || mb_strlen( $query ) < 3 ) {
        echo json_encode( [] );
        exit;
    }

    $url = 'https://nominatim.openstreetmap.org/search?' . http_build_query( [
        'q'              => $query,
        'format'         => 'json',
        'limit'          => 5,
        'addressdetails' => 1,
        'viewbox'        => CITY_VIEWBOX,
        'bounded'        => 1,
    ] );

    $res = http_get( $url, NOMINATIM_USER_AGENT, 10 );

    if ( ! $res['ok'] ) {
        http_response_code( 500 );
        echo json_encode( [ 'error' => 'Geocoding failed', 'details' => $res['error'] ] );
        exit;
    }

    echo $res['body'];
    exit;
}

if ( $service === 'route' ) {
    $from    = $_GET['from'] ?? '';
    $to      = $_GET['to'] ?? '';
    $profile = $_GET['profile'] ?? 'driving';

    $allowed = [ 'driving', 'foot', 'bike' ];
    if ( ! in_array( $profile, $allowed, true ) ) {
        $profile = 'driving';
    }

    if ( empty( $from ) || empty( $to ) ) {
        echo json_encode( [ 'error' => 'Missing coordinates' ] );
        exit;
    }

    $fromParts = explode( ',', $from );
    $toParts   = explode( ',', $to );

    if ( count( $fromParts ) !== 2 || count( $toParts ) !== 2 ) {
        echo json_encode( [ 'error' => 'Invalid coordinates format' ] );
        exit;
    }

    $coords = $fromParts[1] . ',' . $fromParts[0] . ';' . $toParts[1] . ',' . $toParts[0];
    $url    = "https://router.project-osrm.org/route/v1/{$profile}/{$coords}?overview=full&geometries=geojson&steps=false";

    $res = http_get( $url, OSRM_USER_AGENT, 15 );

    if ( ! $res['ok'] ) {
        http_response_code( 500 );
        echo json_encode( [ 'error' => 'Routing failed', 'details' => $res['error'] ] );
        exit;
    }

    echo $res['body'];
    exit;
}

http_response_code( 400 );
echo json_encode( [ 'error' => 'Invalid service' ] );