<?php
require_once __DIR__ . '/BaseRecommender.php';

/**
 * Content-based filtering: compares products by what they ARE
 * (category, brand, price band, words in name/description/specs).
 */
class ContentBasedRecommender extends BaseRecommender
{
    private const WEIGHTS = ['category' => 3.0, 'brand' => 2.0, 'price' => 1.0, 'text' => 2.0];
    private const STOP_WORDS = ['the', 'and', 'with', 'for', 'from', 'this', 'that', 'your', 'you',
        'are', 'its', 'our', 'of', 'in', 'on', 'to', 'is', 'an', 'at', 'or', 'it', 'by', 'as', 'be', 'has', 'have', 'all', 'can', 'will', 'more'];

    /** product_id => feature vector */
    private array $vectors = [];

    /**
     * @param array $products rows with product_id, category_id, brand, product_price,
     *                        product_name, product_description, specs (string)
     */
    public function __construct(array $products)
    {
        $words = [];
        $documentCount = []; // word => number of products containing it

        foreach ($products as $p) {
            $id = (int)$p['product_id'];
            $text = ($p['product_name'] ?? '') . ' ' . ($p['product_description'] ?? '') . ' ' . ($p['specs'] ?? '');
            $words[$id] = array_count_values($this->tokenize($text));
            foreach (array_keys($words[$id]) as $word) {
                $documentCount[$word] = ($documentCount[$word] ?? 0) + 1;
            }
        }

        $total = count($products);
        foreach ($products as $p) {
            $id = (int)$p['product_id'];

            // TF-IDF: a word counts more if it is frequent here but rare elsewhere
            $textVector = [];
            foreach ($words[$id] as $word => $count) {
                $idf = log(($total + 1) / ($documentCount[$word] + 1)) + 1;
                $textVector['word:' . $word] = $count * $idf;
            }

            $vector = $this->scale($textVector, self::WEIGHTS['text']);
            if (!empty($p['category_id'])) {
                $vector['category:' . $p['category_id']] = self::WEIGHTS['category'];
            }
            $brand = strtolower(trim((string)($p['brand'] ?? '')));
            if ($brand !== '') {
                $vector['brand:' . $brand] = self::WEIGHTS['brand'];
            }
            $vector['price:' . $this->priceBand((float)($p['product_price'] ?? 0))] = self::WEIGHTS['price'];

            $this->vectors[$id] = $vector;
        }
    }

    public function similarTo(int $productId, int $limit = 4): array
    {
        if (!isset($this->vectors[$productId])) {
            return [];
        }
        return $this->rank($this->vectors[$productId], [$productId => true], $limit);
    }

    public function recommendFor(array $userWeights, int $limit = 4): array
    {
        // Customer profile = weighted sum of the products they showed interest in
        $profile = [];
        foreach ($userWeights as $productId => $weight) {
            if ($weight <= 0 || !isset($this->vectors[$productId])) {
                continue;
            }
            foreach ($this->vectors[$productId] as $feature => $value) {
                $profile[$feature] = ($profile[$feature] ?? 0) + $weight * $value;
            }
        }
        return $profile ? $this->rank($profile, $userWeights, $limit) : [];
    }

    private function rank(array $target, array $exclude, int $limit): array
    {
        $scores = [];
        foreach ($this->vectors as $id => $vector) {
            if (!isset($exclude[$id])) {
                $scores[$id] = CosineSimilarity::between($target, $vector);
            }
        }
        return $this->top($scores, $limit);
    }

    private function tokenize(string $text): array
    {
        $parts = preg_split('/[^a-z0-9]+/', strtolower(strip_tags($text)), -1, PREG_SPLIT_NO_EMPTY);
        return array_values(array_filter($parts, fn($w) => strlen($w) >= 2 && !in_array($w, self::STOP_WORDS, true)));
    }

    /** Give a vector a fixed length, so a long description cannot drown out category or brand. */
    private function scale(array $vector, float $newLength): array
    {
        $length = CosineSimilarity::length($vector);
        return $length > 0 ? array_map(fn($v) => $v / $length * $newLength, $vector) : [];
    }

    private function priceBand(float $price): string
    {
        if ($price < 10000) return 'under-10k';
        if ($price < 50000) return '10k-50k';
        if ($price < 100000) return '50k-100k';
        if ($price < 200000) return '100k-200k';
        return '200k-plus';
    }
}
