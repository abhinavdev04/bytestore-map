<?php
require_once __DIR__ . '/InteractionMatrix.php';
require_once __DIR__ . '/ContentBasedRecommender.php';
require_once __DIR__ . '/CollaborativeRecommender.php';
require_once __DIR__ . '/HybridRecommender.php';

/**
 * The only class the pages talk to. It reads the database, runs the
 * recommenders and returns product rows ready for product_card.php.
 */
class RecommendationService
{
    private mysqli $db;
    private array $products = [];   // product_id => row
    private array $matrix;
    private ContentBasedRecommender $content;
    private CollaborativeRecommender $collaborative;

    public function __construct(mysqli $db)
    {
        $this->db = $db;

        $specs = [];
        foreach ($this->rows("SELECT product_id, spec_value FROM product_spec") as $s) {
            $specs[$s['product_id']] = ($specs[$s['product_id']] ?? '') . ' ' . $s['spec_value'];
        }

        foreach ($this->rows("SELECT * FROM product") as $p) {
            $p['specs'] = $specs[$p['product_id']] ?? '';
            $this->products[(int)$p['product_id']] = $p;
        }

        $events = $this->rows(
            "SELECT o.customer_id, oi.product_id, 'purchase' AS `signal`, NULL AS rating
               FROM orders o JOIN order_items oi ON oi.order_id = o.order_id
              WHERE o.order_status <> 'Cancelled'
             UNION ALL SELECT customer_id, product_id, 'review', rating FROM product_review
             UNION ALL SELECT customer_id, product_id, 'wishlist', NULL FROM wishlist
             UNION ALL SELECT customer_id, product_id, 'view', NULL FROM recently_viewed"
        );

        $this->matrix = InteractionMatrix::build($events);
        $this->content = new ContentBasedRecommender($this->products);
        $this->collaborative = new CollaborativeRecommender($this->matrix);
    }

    /** "Similar products": content-based. */
    public function similarProducts(int $productId, int $limit = 4): array
    {
        return $this->toRows($this->content->similarTo($productId, PHP_INT_MAX), $limit);
    }

    /** "Shoppers also explored": collaborative. */
    public function alsoLiked(int $productId, int $limit = 4): array
    {
        return $this->toRows($this->collaborative->similarTo($productId, PHP_INT_MAX), $limit);
    }

    /** "Recommended for you": hybrid, or popular products for a new customer. */
    public function forCustomer(int $customerId, int $limit = 4): array
    {
        $mine = $this->matrix[$customerId] ?? [];
        $hybrid = new HybridRecommender($this->collaborative, $this->content);
        $rows = $this->toRows($hybrid->recommendFor($mine, PHP_INT_MAX), $limit);

        if ($rows) {
            return ['title' => 'Recommended for you', 'products' => $rows];
        }

        $popularity = [];
        foreach ($this->matrix as $items) {
            foreach ($items as $id => $weight) {
                if (!isset($mine[$id])) {
                    $popularity[$id] = ($popularity[$id] ?? 0) + $weight;
                }
            }
        }
        arsort($popularity);
        return ['title' => 'Popular right now', 'products' => $this->toRows(array_filter($popularity), $limit)];
    }

    /** Scores to product rows, skipping anything out of stock. */
    private function toRows(array $scores, int $limit): array
    {
        $rows = [];
        foreach ($scores as $id => $score) {
            if (count($rows) >= $limit) {
                break;
            }
            if (($this->products[$id]['product_stock'] ?? 0) > 0) { // same rule as the product card
                $rows[] = $this->products[$id] + ['score' => $score];
            }
        }
        return $rows;
    }

    private function rows(string $sql): array
    {
        $result = mysqli_query($this->db, $sql);
        return $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
    }
}
