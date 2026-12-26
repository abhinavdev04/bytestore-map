<?php
require_once __DIR__ . '/Recommender.php';
require_once __DIR__ . '/CosineSimilarity.php';

/** Code shared by the recommenders. */
abstract class BaseRecommender implements Recommender
{
    /** Keep positive scores, sort best first (ties: lower id first), cut to $limit. */
    protected function top(array $scores, int $limit): array
    {
        $scores = array_filter($scores, fn($s) => $s > 0);
        ksort($scores);
        arsort($scores); // stable sort in PHP 8, so ties keep id order
        return array_slice($scores, 0, max(0, $limit), true);
    }
}
