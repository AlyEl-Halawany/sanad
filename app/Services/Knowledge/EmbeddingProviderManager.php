<?php

namespace App\Services\Knowledge;

use App\Contracts\EmbeddingProvider;
use InvalidArgumentException;

class EmbeddingProviderManager
{
    public function __construct(private readonly ArabicNormalizer $normalizer)
    {
    }

    public function resolve(?string $name = null): EmbeddingProvider
    {
        $name ??= (string) config('sanad.embeddings.provider');
        $dimensions = (int) config('sanad.embeddings.dimensions');

        return match ($name) {
            'deterministic' => new DeterministicEmbedder($this->normalizer, $dimensions),
            'openai' => new OpenAiCompatibleEmbedder(
                (string) config('sanad.embeddings.base_url'),
                (string) config('sanad.embeddings.api_key'),
                (string) config('sanad.embeddings.model'),
                $dimensions,
                (int) config('sanad.embeddings.batch_size'),
            ),
            default => throw new InvalidArgumentException("Unknown embedding provider [{$name}]."),
        };
    }
}
