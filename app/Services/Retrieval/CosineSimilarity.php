<?php

namespace App\Services\Retrieval;

class CosineSimilarity
{
    /**
     * @param  list<float>|null  $a
     * @param  list<float>|null  $b
     */
    public static function between(?array $a, ?array $b): float
    {
        if ($a === null || $b === null || $a === [] || $b === [] || count($a) !== count($b)) {
            return 0.0;
        }

        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        foreach ($a as $i => $value) {
            $other = $b[$i];
            $dot += $value * $other;
            $normA += $value * $value;
            $normB += $other * $other;
        }

        if ($normA <= 0.0 || $normB <= 0.0) {
            return 0.0;
        }

        return $dot / (sqrt($normA) * sqrt($normB));
    }
}
