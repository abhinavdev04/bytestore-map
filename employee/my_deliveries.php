<?php
/** Page for delivery persons: accept today's deliveries, see the route, mark them delivered. */
session_start();
require '../config/config.php';
require '../includes/auth.php';
require '../includes/functions.php';
require '../includes/delivery/location.php';

checkEmployeeLogin();
if (($_SESSION['employee_role'] ?? '') !== 'delivery') {
    header('Location: dashboard.php');
    exit;
}

$me = (int)$_SESSION['employee_id'];
$today = date('Y-m-d');
$mine = "delivery_person_id=$me AND delivery_date='$today'";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = (int)($_POST['order_id'] ?? 0);

    if (isset($_POST['accept'])) {
        $result = mysqli_query($conn, "SELECT order_id, customer_id FROM orders WHERE $mine AND delivery_response='Assigned' AND order_status IN ('Pending','Processing','Shipped')");
        $accepted = 0;
        while ($result && $row = mysqli_fetch_assoc($result)) {
            $id = (int)$row['order_id'];
            mysqli_query($conn, "UPDATE orders SET delivery_response='Accepted', order_status='Shipped' WHERE order_id=$id AND $mine AND delivery_response='Assigned'");
            if (mysqli_affected_rows($conn) === 1) {
                // Tell the customer the order is coming today
                $text = mysqli_real_escape_string($conn, "Your order #$id will be delivered today by " . $_SESSION['employee_name'] . '.');
                mysqli_query($conn, "INSERT INTO customer_notification (customer_id, type, message) VALUES (" . (int)$row['customer_id'] . ", 'delivery', '$text')");
                $accepted++;
            }
        }
        flashMessage('success', "$accepted delivery(s) accepted. Customers have been notified.");
    } elseif (isset($_POST['decline'])) {
        // Back to the staff list so it can be given to someone else
        mysqli_query($conn, "UPDATE orders SET delivery_person_id=NULL, delivery_date=NULL, delivery_response='Declined' WHERE order_id=$order_id AND $mine AND delivery_response='Assigned'");
        flashMessage('success', "Order #$order_id declined.");
    } elseif (isset($_POST['delivered'])) {
        mysqli_query($conn, "UPDATE orders SET order_status='Delivered' WHERE order_id=$order_id AND $mine AND delivery_response='Accepted' AND order_status='Shipped'");
        flashMessage('success', "Order #$order_id marked as delivered.");
    }
    header('Location: my_deliveries.php');
    exit;
}

$orders = mysqli_fetch_all(mysqli_query($conn, "SELECT o.*, c.customer_name FROM orders o JOIN customer c ON o.customer_id = c.customer_id
    WHERE $mine AND order_status <> 'Cancelled' ORDER BY o.order_id"), MYSQLI_ASSOC);

$waiting = 0;
$points = []; // accepted, not yet delivered, with a map point
foreach ($orders as $o) {
    $waiting += $o['delivery_response'] === 'Assigned' && $o['order_status'] !== 'Delivered';
    $point = readDeliveryLocation($o);
    if ($point && $o['delivery_response'] === 'Accepted' && $o['order_status'] === 'Shipped' && count($points) < MAX_STOPS) {
        $points[(int)$o['order_id']] = $o + ['point' => $point];
    }
}
$message = flashMessage('success');

$page_title = 'My Deliveries';
include '../includes/header.php';
?>
<div class="card">
    <h2>My Deliveries for <?php echo date('M j, Y'); ?></h2>
    <?php if ($message): ?><div class="alert alert-success"><?php echo e($message); ?></div><?php endif; ?>

    <?php if ($waiting): ?>
        <div class="alert alert-success" role="status"><i class="fa-solid fa-bell"></i> You have <?php echo $waiting; ?> delivery(s) today waiting for you to accept.</div>
        <form method="POST" style="margin-bottom:1rem;"><button type="submit" name="accept" class="btn btn--primary">Accept today's deliveries</button></form>
    <?php endif; ?>

    <?php if (!$orders): ?>
        <p class="text-muted">No deliveries are assigned to you today.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Order</th><th>Customer</th><th>Phone</th><th>Address</th><th>Total</th><th>Payment</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td>#<?php echo (int)$o['order_id']; ?></td>
                    <td><?php echo e($o['customer_name']); ?></td>
                    <td><?php echo e($o['customer_phone']); ?></td>
                    <td><?php echo e($o['shipping_address']); ?></td>
                    <td><?php echo formatPrice($o['total_amount']); ?></td>
                    <td><?php echo e($o['payment_status']); ?></td>
                    <td><?php echo e($o['order_status'] === 'Delivered' ? 'Delivered' : $o['delivery_response']); ?></td>
                    <td>
                        <form method="POST">
                            <input type="hidden" name="order_id" value="<?php echo (int)$o['order_id']; ?>">
                            <?php if ($o['delivery_response'] === 'Assigned' && $o['order_status'] !== 'Delivered'): ?>
                                <button type="submit" name="decline" class="btn btn--sm btn--outline">Decline</button>
                            <?php elseif ($o['delivery_response'] === 'Accepted' && $o['order_status'] === 'Shipped'): ?>
                                <button type="submit" name="delivered" class="btn btn--sm btn--primary">Mark delivered</button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php if ($points) include '../includes/delivery/route_view.php'; ?>

<?php include '../includes/footer.php'; ?>
