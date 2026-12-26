<?php
/**
 * Turns raw customer activity into one interest weight per customer and product.
 * Purchase 5, review = its stars, wishlist 3, view 1. The strongest signal wins.
 * A review of 1 or 2 stars sets the weight to 0 (the customer did not like it).
 */
class InteractionMatrix
{
    private const SIGNAL_WEIGHTS = ['purchase' => 5, 'wishlist' => 3, 'view' => 1];

    /**
     * @param array $events rows of customer_id, product_id, signal, rating
     * @return array customer_id => [product_id => weight]
     */
    public static function build(array $events): array
    {
        $matrix = [];
        $disliked = [];

        foreach ($events as $e) {
            $customer = (int)$e['customer_id'];
            $product = (int)$e['product_id'];

            if ($e['signal'] === 'review') {
                $weight = (int)$e['rating'];
                if ($weight <= 2) {
                    $disliked[$customer][$product] = true;
                    $weight = 0;
                }
            } else {
                $weight = self::SIGNAL_WEIGHTS[$e['signal']] ?? 0;
            }

            $matrix[$customer][$product] = max($matrix[$customer][$product] ?? 0, $weight);
        }

        // Keep disliked products in the list (so they are not recommended again) with weight 0
        foreach ($disliked as $customer => $products) {
            foreach (array_keys($products) as $product) {
                $matrix[$customer][$product] = 0;
            }
        }
        return $matrix;
    }
}
