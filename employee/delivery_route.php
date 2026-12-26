<?php
session_start();
require '../config/config.php';
require '../includes/auth.php';
require '../includes/functions.php';
require '../includes/delivery/RoutePlanner.php';
require '../includes/delivery/location.php';
require '../includes/delivery/osrm.php';

checkEmployeeLogin();

$result = mysqli_query($conn, "SELECT o.order_id, o.shipping_address, o.order_status, o.payment_status,
           o.delivery_lat, o.delivery_lng, c.customer_name
    FROM orders o JOIN customer c ON o.customer_id = c.customer_id
    WHERE o.order_status IN ('Pending', 'Processing', 'Shipped')
    ORDER BY o.order_id");

$orders = [];  // open orders with a saved point in the Valley
$others = [];  // open orders without one
while ($result && $row = mysqli_fetch_assoc($result)) {
    $point = readDeliveryLocation($row);
    if ($point) {
        $orders[(int)$row['order_id']] = $row + ['point' => $point];
    } else {
        $others[] = $row;
    }
}

// Selected orders; on first visit, the oldest ones up to the limit
$selected = isset($_GET['plan'])
    ? array_map('intval', array_filter((array)($_GET['orders'] ?? []), 'is_scalar'))
    : array_slice(array_keys($orders), 0, MAX_STOPS);
$selected = array_values(array_intersect(array_keys($orders), $selected));

$route = null;
$too_many = count($selected) > MAX_STOPS;
if ($selected && !$too_many) {
    $stops = [];
    foreach ($selected as $id) {
        $stops['#' . $id] = $orders[$id]['point'];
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
}

$page_title = 'Delivery Route';
include '../includes/header.php';
?>
<div class="card">
    <h2>Kathmandu Valley Delivery Route</h2>
    <?php if (!$orders): ?>
        <p>There are no open orders with a delivery point.</p>
    <?php else: ?>
    <form method="GET">
        <table>
            <thead><tr><th>Include</th><th>Order</th><th>Customer</th><th>Address</th><th>Status</th><th>Payment</th></tr></thead>
            <tbody>
            <?php foreach ($orders as $id => $o): ?>
                <tr>
                    <td><input type="checkbox" name="orders[]" value="<?php echo $id; ?>" <?php echo in_array($id, $selected, true) ? 'checked' : ''; ?>></td>
                    <td><a href="order_details.php?id=<?php echo $id; ?>">#<?php echo $id; ?></a></td>
                    <td><?php echo e($o['customer_name']); ?></td>
                    <td><?php echo e($o['shipping_address']); ?></td>
                    <td><?php echo e($o['order_status']); ?></td>
                    <td><?php echo e($o['payment_status']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <button type="submit" name="plan" value="1" class="btn btn--primary">Plan route</button>
    </form>
    <?php endif; ?>
</div>

<?php if ($too_many): ?>
<div class="card"><div class="alert alert-error">Select at most <?php echo MAX_STOPS; ?> orders for one round.</div></div>
<?php elseif ($route): ?>
<div class="card">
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
        <?php foreach ($route['order'] as $name): $o = $orders[(int)substr($name, 1)]; ?>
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
<?php elseif ($orders): ?>
<div class="card"><p>Select at least one order.</p></div>
<?php endif; ?>

<?php if ($others): ?>
<div class="card">
    <h3>Open orders without a delivery point</h3>
    <ul>
        <?php foreach ($others as $o): ?>
            <li>#<?php echo (int)$o['order_id']; ?>: <?php echo e($o['shipping_address']); ?> (<?php echo e($o['order_status']); ?>)</li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
