<?php
/**
 * Route card with map, used by staff and delivery persons.
 * Expects $points: [order_id => row with point, customer_name, shipping_address].
 */
require_once __DIR__ . '/RoutePlanner.php';
require_once __DIR__ . '/osrm.php';

$stops = [];
foreach ($points as $id => $o) {
    $stops['#' . $id] = $o['point'];
}
$matrix = roadMatrix(array_merge([SHOP_LOCATION], array_values($stops)));
$route = (new RoutePlanner(SHOP_LOCATION))->plan($stops, $matrix);

// Shop, stops in the chosen order, shop again
$path = [SHOP_LOCATION];
foreach ($route['order'] as $name) {
    $path[] = $stops[$name];
}
$path[] = SHOP_LOCATION;

$line = $matrix ? roadShape($path) : null;
$map_data = [
    'shop' => SHOP_LOCATION,
    'stops' => array_map(fn($name) => ['name' => $name] + $stops[$name], $route['order']),
    'line' => $line ?: array_map(fn($p) => [$p['lat'], $p['lng']], $path),
];
?>
<div class="card" id="route">
    <h3>Suggested route</h3>
    <?php if (!$matrix): ?>
        <div class="alert alert-error">Road distances are unavailable, so this route uses straight-line distances.</div>
    <?php endif; ?>
    <p>
        <strong><?php echo $matrix ? 'Road distance' : 'Straight-line distance'; ?>:</strong>
        <?php echo number_format($route['distance'], 1); ?> km
    </p>
    <p class="text-muted"><?php echo $route['method'] === 'exact'
        ? 'Method: exact search (shortest order for these distances).'
        : 'Method: nearest neighbour + 2-opt (a good order, not guaranteed to be the shortest).'; ?>
        Traffic is not considered.</p>
    <link rel="stylesheet" href="../assets/vendor/leaflet/leaflet.css">
    <div id="route-map" style="height:460px; border-radius:8px;"></div>
    <ol start="0">
        <li>Start at the shop</li>
        <?php foreach ($route['order'] as $name): $o = $points[(int)substr($name, 1)]; ?>
            <li><?php echo e($name . ' ' . $o['customer_name'] . ', ' . $o['shipping_address']); ?></li>
        <?php endforeach; ?>
        <li>Return to the shop</li>
    </ol>
</div>
<script src="../assets/vendor/leaflet/leaflet.js"></script>
<script>
(function () {
    var data = <?php echo json_encode($map_data, JSON_HEX_TAG | JSON_HEX_AMP); ?>;
    var map = L.map('route-map');
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);
    var line = L.polyline(data.line, { weight: 4 }).addTo(map);
    map.fitBounds(line.getBounds(), { padding: [30, 30] });
    L.circleMarker(data.shop, { radius: 10, color: '#c0392b', fillOpacity: 0.9 }).addTo(map)
        .bindTooltip('Shop', { permanent: true });
    data.stops.forEach(function (stop, i) {
        L.marker(stop).addTo(map).bindTooltip((i + 1) + '. ' + stop.name, { permanent: true });
    });
})();
</script>
