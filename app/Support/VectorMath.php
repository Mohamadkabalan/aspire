<?php

namespace App\Support;

/**
 * Small, dependency-free vector helpers for ranking stored embeddings in PHP.
 *
 * Fine for a library-sized catalogue (thousands of books). For larger data sets,
 * move the similarity search into the database (pgvector, MySQL/MariaDB vectors).
 */
final class VectorMath
{
    /**
     * Cosine similarity in [-1, 1]; 0.0 for empty, mismatched or zero-length vectors.
     *
     * @param  array<int, float|int>  $a
     * @param  array<int, float|int>  $b
     */
    public static function cosine(array $a, array $b): float
    {
        $n = count($a);
        if ($n === 0 || $n !== count($b)) {
            return 0.0;
        }

        $dot = $normA = $normB = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $x = (float) $a[$i];
            $y = (float) $b[$i];
            $dot += $x * $y;
            $normA += $x * $x;
            $normB += $y * $y;
        }

        if ($normA === 0.0 || $normB === 0.0) {
            return 0.0;
        }

        return $dot / (sqrt($normA) * sqrt($normB));
    }

    /**
     * Rank candidates by similarity to the query vector.
     *
     * @param  array<int, float|int>  $query
     * @param  array<int|string, array<int, float|int>>  $candidates  id => vector
     * @return array<int|string, float> id => score, best first, at most $limit entries
     */
    public static function rank(array $query, array $candidates, int $limit, float $minScore = 0.0): array
    {
        $scores = [];
        foreach ($candidates as $id => $vector) {
            $score = self::cosine($query, $vector);
            if ($score >= $minScore) {
                $scores[$id] = $score;
            }
        }

        arsort($scores);

        return array_slice($scores, 0, max(0, $limit), true);
    }
}
