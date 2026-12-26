<?php
require_once __DIR__ . '/BaseRecommender.php';

/**
 * Item-based collaborative filtering: compares products by WHO showed interest
 * in them. It never looks at category, brand or description.
 */
class CollaborativeRecommender extends BaseRecommender
{
    /** product_id => [customer_id => weight] */
    private array $itemVectors = [];

    /** @param array $matrix customer_id => [product_id => weight] */
    public function __construct(array $matrix)
    {
        foreach ($matrix as $customerId => $items) {
            foreach ($items as $productId => $weight) {
                if ($weight > 0) {
                    $this->itemVectors[$productId][$customerId] = $weight;
                }
            }
        }
    }

    public function similarTo(int $productId, int $limit = 4): array
    {
        if (!isset($this->itemVectors[$productId])) {
            return []; // nobody has interacted with it yet (cold start)
        }
        $scores = [];
        foreach ($this->itemVectors as $otherId => $vector) {
            if ($otherId !== $productId) {
                $scores[$otherId] = CosineSimilarity::between($this->itemVectors[$productId], $vector);
            }
        }
        return $this->top($scores, $limit);
    }

    public function recommendFor(array $userWeights, int $limit = 4): array
    {
        $scores = [];
        foreach ($userWeights as $productId => $weight) {
            if ($weight <= 0) {
                continue;
            }
            foreach ($this->similarTo((int)$productId, PHP_INT_MAX) as $otherId => $similarity) {
                if (!isset($userWeights[$otherId])) { // skip what the customer already knows
                    $scores[$otherId] = ($scores[$otherId] ?? 0) + $similarity * $weight;
                }
            }
        }
        return $this->top($scores, $limit);
    }
}
