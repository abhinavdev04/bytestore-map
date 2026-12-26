<?php
/**
 * Cosine similarity between two sparse vectors (feature => number).
 * Used by BOTH recommenders, so it is written only once.
 */
class CosineSimilarity
{
    public static function between(array $a, array $b): float
    {
        $dot = 0.0;
        foreach ($a as $key => $value) {
            if (isset($b[$key])) {
                $dot += $value * $b[$key];
            }
        }

        $lengths = self::length($a) * self::length($b);

        return $lengths > 0 ? $dot / $lengths : 0.0; // empty vector: nothing in common
    }

    public static function length(array $vector): float
    {
        $sum = 0.0;
        foreach ($vector as $value) {
            $sum += $value * $value;
        }
        return sqrt($sum);
    }
}
