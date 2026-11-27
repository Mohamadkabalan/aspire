<?php

namespace Tests\Unit;

use App\Support\VectorMath;
use PHPUnit\Framework\TestCase;

class VectorMathTest extends TestCase
{
    public function test_cosine_of_identical_vectors_is_one(): void
    {
        $this->assertEqualsWithDelta(1.0, VectorMath::cosine([1, 2, 3], [1, 2, 3]), 1e-9);
    }

    public function test_cosine_of_orthogonal_vectors_is_zero(): void
    {
        $this->assertEqualsWithDelta(0.0, VectorMath::cosine([1, 0], [0, 1]), 1e-9);
    }

    public function test_cosine_ignores_magnitude(): void
    {
        $this->assertEqualsWithDelta(1.0, VectorMath::cosine([1, 1], [5, 5]), 1e-9);
    }

    public function test_cosine_is_zero_for_empty_mismatched_or_zero_vectors(): void
    {
        $this->assertSame(0.0, VectorMath::cosine([], []));
        $this->assertSame(0.0, VectorMath::cosine([1, 2], [1, 2, 3]));
        $this->assertSame(0.0, VectorMath::cosine([0, 0], [1, 1]));
    }

    public function test_rank_orders_by_similarity_applies_threshold_and_limit(): void
    {
        $query = [1.0, 0.0];
        $candidates = [
            10 => [0.9, 0.1],   // close
            20 => [0.0, 1.0],   // orthogonal
            30 => [1.0, 0.0],   // identical
            40 => [0.7, 0.7],   // in between
        ];

        $ranked = VectorMath::rank($query, $candidates, limit: 3, minScore: 0.5);

        $this->assertSame([30, 10, 40], array_keys($ranked));
        $this->assertCount(3, $ranked);
        $this->assertArrayNotHasKey(20, VectorMath::rank($query, $candidates, limit: 10, minScore: 0.5));
    }
}
