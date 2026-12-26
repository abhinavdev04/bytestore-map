<?php
session_start();
require '../config/config.php';
require '../includes/auth.php';
require '../includes/functions.php';
require '../includes/cart_data.php';

checkCustomerLogin();

// The side cart calls this page with ajax=1 and gets the cart back as JSON
$ajax = isset($_POST['ajax']);
if ($ajax) {
    ob_start();
}
if ($ajax && isset($_POST['remove'])) {
    $remove = (int)$_POST['remove'];
    mysqli_query($conn, "DELETE FROM cart WHERE cart_id=$remove AND customer_id=" . (int)$_SESSION['customer_id']);
    ob_clean();
        jsonResponse(cartData($conn, (int)$_SESSION['customer_id']));
}

if (isset($_POST['product_id']) && isset($_POST['quantity'])) {
    $customer_id = $_SESSION['customer_id'];
    $product_id = (int)$_POST['product_id'];
    $quantity = max(1, (int)$_POST['quantity']);
    $variant_id = isset($_POST['variant_id']) && $_POST['variant_id'] !== '' ? (int)$_POST['variant_id'] : null;
    
    if ($variant_id) {
        $result = mysqli_query($conn, "SELECT * FROM cart WHERE customer_id=$customer_id AND product_id=$product_id AND variant_id=$variant_id");
    } else {
        $result = mysqli_query($conn, "SELECT * FROM cart WHERE customer_id=$customer_id AND product_id=$product_id AND variant_id IS NULL");
    }

    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        mysqli_query($conn, "UPDATE cart SET quantity=" . ($row['quantity'] + $quantity) . " WHERE cart_id=" . $row['cart_id']);
    } else {
        if ($variant_id) {
            mysqli_query($conn, "INSERT INTO cart (customer_id, product_id, variant_id, quantity) VALUES ($customer_id, $product_id, $variant_id, $quantity)");
        } else {
            mysqli_query($conn, "INSERT INTO cart (customer_id, product_id, quantity) VALUES ($customer_id, $product_id, $quantity)");
        }
    }
    if ($ajax) {
        ob_clean();
        jsonResponse(cartData($conn, (int)$customer_id));
    }
    header("Location: cart.php");
    exit();
}
header("Location: shop.php");
exit();
?>
