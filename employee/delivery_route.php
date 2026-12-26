<?php
session_start();
require '../config/config.php';
require '../includes/auth.php';
require '../includes/functions.php';
require '../includes/delivery/location.php';

checkEmployeeLogin();

// Staff gives the ticked orders to a delivery person for a chosen day
$message = '';
$assign_error = '';
if (isset($_POST['assign'])) {
    $person = (int)($_POST['delivery_person_id'] ?? 0);
    $date = $_POST['delivery_date'] ?? '';
    $ids = array_filter(array_map('intval', (array)($_POST['orders'] ?? [])));
    $is_delivery = mysqli_num_rows(mysqli_query($conn, "SELECT 1 FROM employee WHERE employee_id=$person AND role='delivery'"));
    if (!$ids || !$is_delivery || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < date('Y-m-d')) {
        $assign_error = 'Tick at least one order, choose a delivery person and a date from today onwards.';
    } else {
        // An already accepted delivery is not reassigned
        mysqli_query($conn, "UPDATE orders SET delivery_person_id=$person, delivery_date='$date', delivery_response='Assigned'
            WHERE order_id IN (" . implode(',', $ids) . ") AND order_status IN ('Pending','Processing','Shipped')
            AND (delivery_response IS NULL OR delivery_response <> 'Accepted')");
        $message = mysqli_affected_rows($conn) . ' order(s) assigned.';
    }
}
$people = mysqli_fetch_all(mysqli_query($conn, "SELECT employee_id, employee_name FROM employee WHERE role='delivery' ORDER BY employee_name"), MYSQLI_ASSOC);

$result = mysqli_query($conn, "SELECT o.order_id, o.shipping_address, o.order_status, o.payment_status,
           o.delivery_lat, o.delivery_lng, o.delivery_date, o.delivery_response, c.customer_name, d.employee_name AS delivery_name
    FROM orders o JOIN customer c ON o.customer_id = c.customer_id
    LEFT JOIN employee d ON o.delivery_person_id = d.employee_id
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

$too_many = count($selected) > MAX_STOPS;
$points = [];
foreach ($selected as $id) {
    $points[$id] = $orders[$id];
}
$page_title = 'Delivery Route';
include '../includes/header.php';
?>
<div class="card">
    <h2>Kathmandu Valley Delivery Route</h2>
    <?php if ($message): ?><div class="alert alert-success"><?php echo e($message); ?></div><?php endif; ?>
    <?php if ($assign_error): ?><div class="alert alert-error"><?php echo e($assign_error); ?></div><?php endif; ?>
    <?php if (!$orders): ?>
        <p>There are no open orders with a delivery point.</p>
    <?php else: ?>
    <form method="GET" action="delivery_route.php#route">
        <p>Tick orders, then plan the route or assign them to a delivery person.</p>
        <button type="submit" name="plan" value="1" class="btn btn--primary">Plan route</button>
        <h3 style="margin-top:1rem;">Assign ticked orders</h3>
        <?php if ($people): ?>
            <div class="form-row">
                <div class="form-group"><label>Delivery person</label>
                    <select name="delivery_person_id">
                        <?php foreach ($people as $p): ?><option value="<?php echo (int)$p['employee_id']; ?>"><?php echo e($p['employee_name']); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Delivery date</label><input type="date" name="delivery_date" value="<?php echo date('Y-m-d'); ?>" min="<?php echo date('Y-m-d'); ?>"></div>
            </div>
            <button type="submit" name="assign" value="1" class="btn btn--outline" formmethod="post" formaction="delivery_route.php">Assign to delivery person</button>
        <?php else: ?>
            <p class="text-muted">Add a delivery person under Manage Employees first.</p>
        <?php endif; ?>
        <table>
            <thead><tr><th>Include</th><th>Order</th><th>Customer</th><th>Address</th><th>Status</th><th>Payment</th><th>Delivery</th></tr></thead>
            <tbody>
            <?php foreach ($orders as $id => $o): ?>
                <tr>
                    <td><input type="checkbox" name="orders[]" value="<?php echo $id; ?>" <?php echo in_array($id, $selected, true) ? 'checked' : ''; ?>></td>
                    <td><a href="order_details.php?id=<?php echo $id; ?>">#<?php echo $id; ?></a></td>
                    <td><?php echo e($o['customer_name']); ?></td>
                    <td><?php echo e($o['shipping_address']); ?></td>
                    <td><?php echo e($o['order_status']); ?></td>
                    <td><?php echo e($o['payment_status']); ?></td>
                    <td><?php echo $o['delivery_response'] ? e($o['delivery_response'] . ($o['delivery_name'] ? ': ' . $o['delivery_name'] : '') . ', ' . $o['delivery_date']) : 'Not assigned'; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

    </form>
    <?php endif; ?>
</div>

<?php if ($too_many): ?>
<div class="card"><div class="alert alert-error">Select at most <?php echo MAX_STOPS; ?> orders for one round.</div></div>
<?php elseif ($points): ?>
<?php include '../includes/delivery/route_view.php'; ?>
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
