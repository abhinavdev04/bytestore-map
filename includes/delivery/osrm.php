<?php
/** Road distances and road shapes from an OSRM server. Both return null on failure. */
require_once __DIR__ . '/config.php';

function osrmRequest(string $service, array $points, string $query): ?array
{
    // OSRM expects longitude first, then latitude
    $coordinates = implode(';', array_map(fn($p) => sprintf('%.7F,%.7F', $p['lng'], $p['lat']), $points));
    $curl = curl_init(OSRM_URL . "/$service/v1/driving/$coordinates?$query");
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_USERAGENT => 'ByteStore student project',
    ]);
    $body = curl_exec($curl);
    $data = is_string($body) ? json_decode($body, true) : null;

    if (($data['code'] ?? '') !== 'Ok') {
        error_log('ByteStore OSRM ' . $service . ' failed: ' . (curl_error($curl) ?: substr((string)$body, 0, 200)));
        return null;
    }
    return $data;
}

/** @return array|null km[from][to] between every pair of points, in the order given */
function roadMatrix(array $points): ?array
{
    $points = array_values($points);
    $data = osrmRequest('table', $points, 'annotations=distance');
    $metres = $data['distances'] ?? null;
    if (!is_array($metres) || count($metres) !== count($points)) {
        return null;
    }

    $km = [];
    foreach ($metres as $from => $row) {
        foreach ($row as $to => $value) {
            if (!is_numeric($value)) {
                return null; // no road between two of the points
            }
            $km[$from][$to] = $value / 1000;
        }
    }
    return $km;
}

/** @return array|null list of [lat, lng] following the roads through the points */
function roadShape(array $points): ?array
{
    $data = osrmRequest('route', array_values($points), 'overview=full&geometries=geojson');
    $line = $data['routes'][0]['geometry']['coordinates'] ?? null;
    return $line ? array_map(fn($c) => [$c[1], $c[0]], $line) : null;
}
