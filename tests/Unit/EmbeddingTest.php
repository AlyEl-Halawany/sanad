<?php

namespace Tests\Unit;

use App\Services\Knowledge\ArabicNormalizer;
use App\Services\Knowledge\DeterministicEmbedder;
use App\Services\Retrieval\CosineSimilarity;
use PHPUnit\Framework\TestCase;

class EmbeddingTest extends TestCase
{
    public function test_it_is_deterministic_and_normalised(): void
    {
        $embedder = new DeterministicEmbedder(new ArabicNormalizer, 64);

        $first = $embedder->embed(['سياسة الاسترجاع خلال ١٤ يوم'])[0];
        $second = $embedder->embed(['سياسة الاسترجاع خلال ١٤ يوم'])[0];

        $this->assertSame($first, $second);
        $this->assertCount(64, $first);
        $this->assertEqualsWithDelta(1.0, sqrt(array_sum(array_map(fn ($v) => $v * $v, $first))), 0.001);
    }

    public function test_related_text_scores_above_unrelated_text(): void
    {
        $embedder = new DeterministicEmbedder(new ArabicNormalizer, 512);
        [$query, $related, $unrelated] = $embedder->embed([
            'الاسترجاع والاستبدال خلال ١٤ يوم',
            'سياسة الاسترجاع والاستبدال للجهاز خلال ١٤ يوم من الاستلام',
            'مواعيد عمل المعرض في مدينة نصر من ١٠ صباحاً',
        ]);

        $this->assertGreaterThan(CosineSimilarity::between($query, $unrelated), CosineSimilarity::between($query, $related));
    }

    public function test_cosine_handles_missing_vectors(): void
    {
        $this->assertSame(0.0, CosineSimilarity::between(null, [1.0, 0.0]));
        $this->assertSame(0.0, CosineSimilarity::between([0.0, 0.0], [1.0, 0.0]));
        $this->assertEqualsWithDelta(1.0, CosineSimilarity::between([1.0, 0.0], [2.0, 0.0]), 0.0001);
    }
}
