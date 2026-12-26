<?php
require_once __DIR__ . '/BaseRecommender.php';

/** Mixes the collaborative and content-based results. */
class HybridRecommender extends BaseRecommender
{
    private Recommender $collaborative;
    private Recommender $content;
    private float $alpha; // share given to collaborative filtering, 0 to 1

    public function __construct(Recommender $collaborative, Recommender $content, float $alpha = 0.5)
    {
        if ($alpha < 0 || $alpha > 1) {
            throw new InvalidArgumentException('alpha must be between 0 and 1');
        }
        $this->collaborative = $collaborative;
        $this->content = $content;
        $this->alpha = $alpha;
    }

    public function similarTo(int $productId, int $limit = 4): array
    {
        return $this->mix(
            $this->collaborative->similarTo($productId, PHP_INT_MAX),
            $this->content->similarTo($productId, PHP_INT_MAX),
            $limit
        );
    }

    public function recommendFor(array $userWeights, int $limit = 4): array
    {
        return $this->mix(
            $this->collaborative->recommendFor($userWeights, PHP_INT_MAX),
            $this->content->recommendFor($userWeights, PHP_INT_MAX),
            $limit
        );
    }

    /** The two scores have different ranges, so divide each by its own maximum first. */
    private function mix(array $cf, array $cb, int $limit): array
    {
        $scores = [];
        foreach ([[$cf, $this->alpha], [$cb, 1 - $this->alpha]] as [$list, $share]) {
            if (!$list) {
                continue;
            }
            $max = max($list);
            foreach ($list as $id => $score) {
                $scores[$id] = ($scores[$id] ?? 0) + $share * $score / $max;
            }
        }
        return $this->top($scores, $limit);
    }
}
