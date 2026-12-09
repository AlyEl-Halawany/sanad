<?php

namespace App\Services\Knowledge;

use App\Contracts\EmbeddingProvider;

/**
 * A dependency-free embedding provider.
 *
 * It maps normalised Arabic/English tokens (and bigrams) into a fixed-width
 * vector with the hashing trick and L2-normalises the result. It is not a
 * semantic model, but it is deterministic, needs no network or key, and gives
 * the retrieval stack a real vector to fuse with the lexical index, which is
 * what makes the demo and the test suite runnable offline. Swap the provider
 * for `openai` to get production-grade embeddings; nothing downstream changes.
 */
class DeterministicEmbedder implements EmbeddingProvider
{
    private const BIGRAM_WEIGHT = 0.45;

    /** Character trigrams: the cheap way to survive Arabic morphology (فلاتر/فلتر). */
    private const TRIGRAM_WEIGHT = 0.35;

    public function __construct(
        private readonly ArabicNormalizer $normalizer,
        private readonly int $dimensions = 384,
    ) {}

    public function name(): string
    {
        return 'deterministic';
    }

    public function model(): string
    {
        return 'hashed-tf-'.$this->dimensions;
    }

    public function dimensions(): int
    {
        return $this->dimensions;
    }

    public function embed(array $texts): array
    {
        return array_map(fn (string $text) => $this->vector($text), $texts);
    }

    public function embedQuery(array $texts): array
    {
        return $this->embed($texts);
    }

    /**
     * @return list<float>
     */
    private function vector(string $text): array
    {
        $vector = array_fill(0, $this->dimensions, 0.0);
        $tokens = $this->normalizer->tokens($text);

        if ($tokens === []) {
            return $vector;
        }

        $counts = [];
        foreach ($tokens as $token) {
            $counts[$token] = ($counts[$token] ?? 0) + 1;
        }

        foreach ($counts as $token => $count) {
            $this->accumulate($vector, $token, 1.0 + log(1.0 + $count));
        }

        for ($i = 1, $n = count($tokens); $i < $n; $i++) {
            $this->accumulate($vector, $tokens[$i - 1].' '.$tokens[$i], self::BIGRAM_WEIGHT);
        }

        foreach ($tokens as $token) {
            $length = mb_strlen($token);
            if ($length < 4) {
                continue;
            }

            $padded = '_'.$token.'_';
            for ($i = 0; $i + 3 <= $length + 2; $i++) {
                $this->accumulate($vector, 'c:'.mb_substr($padded, $i, 3), self::TRIGRAM_WEIGHT);
            }
        }

        return $this->normalize($vector);
    }

    /**
     * @param  array<int, float>  $vector
     */
    private function accumulate(array &$vector, string $feature, float $weight): void
    {
        $hash = (int) sprintf('%u', crc32($feature));
        $index = $hash % $this->dimensions;
        $sign = (($hash >> 16) & 1) === 1 ? 1.0 : -1.0;
        $vector[$index] += $sign * $weight;
    }

    /**
     * @param  list<float>  $vector
     * @return list<float>
     */
    private function normalize(array $vector): array
    {
        $norm = 0.0;
        foreach ($vector as $value) {
            $norm += $value * $value;
        }

        $norm = sqrt($norm);
        if ($norm <= 0.0) {
            return $vector;
        }

        return array_map(fn (float $value) => round($value / $norm, 6), $vector);
    }
}
