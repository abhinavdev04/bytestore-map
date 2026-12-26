<?php
/** Checks the point a customer picked on the map. */
require_once __DIR__ . '/config.php';

function isInValley(float $lat, float $lng): bool
{
    return $lat >= VALLEY_BOUNDS['south'] && $lat <= VALLEY_BOUNDS['north']
        && $lng >= VALLEY_BOUNDS['west'] && $lng <= VALLEY_BOUNDS['east'];
}

/** @return array|null ['lat' => float, 'lng' => float], or null if missing or outside the Valley */
function readDeliveryLocation(array $post): ?array
{
    $lat = $post['delivery_lat'] ?? null;
    $lng = $post['delivery_lng'] ?? null;
    if (!is_numeric($lat) || !is_numeric($lng) || !isInValley((float)$lat, (float)$lng)) {
        return null;
    }
    return ['lat' => round((float)$lat, 7), 'lng' => round((float)$lng, 7)];
}
