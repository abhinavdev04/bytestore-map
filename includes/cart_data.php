<?php
/** The customer's cart in the form the side cart needs. */
function cartData($conn, int $customer_id): array
{
    $result = mysqli_query($conn, "SELECT c.cart_id, c.quantity, p.*, pv.variant_price, pv.variant_name
        FROM cart c JOIN product p ON c.product_id = p.product_id
        LEFT JOIN product_variant pv ON c.variant_id = pv.variant_id
        WHERE c.customer_id = $customer_id ORDER BY c.cart_id DESC");

    $items = [];
    $total = 0;
    $count = 0;
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $price = $row['variant_price'] ? (float)$row['variant_price'] : getProductPricing($row)['price'];
        $total += $price * $row['quantity'];
        $count += $row['quantity'];
        $items[] = [
            'cart_id' => (int)$row['cart_id'],
            'name' => $row['product_name'],
            'variant' => (string)$row['variant_name'],
            'quantity' => (int)$row['quantity'],
            'price' => formatPrice($price),
            'image' => resolveProductImage($row['product_image_path']),
        ];
    }
    // The header badge counts the same way as the rest of the site
    return ['items' => $items, 'total' => formatPrice($total), 'count' => getCartCount($conn, $customer_id)];
}
