<?php

namespace App\Services\Knowledge;

use App\Contracts\EmbeddingProvider;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Any OpenAI-compatible /embeddings endpoint (OpenAI, Azure-compatible
 * gateways, local llama.cpp or Ollama proxies). Configured by env so the same
 * build runs against a paid provider or a self-hosted one.
 */
class OpenAiCompatibleEmbedder implements EmbeddingProvider
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $apiKey,
        private readonly string $model,
        private readonly int $dimensions,
        private readonly int $batchSize = 32,
    ) {
    }

    public function name(): string
    {
        return 'openai';
    }

    public function model(): string
    {
        return $this->model;
    }

    public function dimensions(): int
    {
        return $this->dimensions;
    }

    public function embed(array $texts): array
    {
        $vectors = [];

        foreach (array_chunk($texts, max(1, $this->batchSize)) as $batch) {
            foreach ($this->request($batch) as $vector) {
                $vectors[] = $vector;
            }
        }

        return $vectors;
    }

    public function embedQuery(array $texts): array
    {
        return $this->embed($texts);
    }

    /**
     * @param  list<string>  $batch
     * @return list<list<float>>
     */
    private function request(array $batch): array
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('No embedding API key configured.');
        }

        $response = Http::withToken($this->apiKey)
            ->acceptJson()
            ->timeout(30)
            ->retry(2, 250)
            ->post(rtrim($this->baseUrl, '/').'/embeddings', [
                'model' => $this->model,
                'input' => array_values($batch),
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Embedding request failed: '.$response->status());
        }

        /** @var array<int, array{embedding: array<int, float>}> $data */
        $data = $response->json('data', []);

        return array_map(fn (array $row) => array_map('floatval', $row['embedding']), $data);
    }
}
