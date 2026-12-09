<?php

namespace App\Services\Knowledge;

use App\Contracts\EmbeddingProvider;
use App\Models\KbArticle;
use App\Services\Knowledge\ArabicNormalizer;
use Illuminate\Support\Facades\DB;

/**
 * Turns an article into embedded, normalised chunks. Re-indexing is idempotent:
 * chunks are rebuilt from the current body inside one transaction.
 */
class KnowledgeIndexer
{
    public function __construct(
        private readonly Chunker $chunker,
        private readonly EmbeddingProvider $embedder,
        private readonly ArabicNormalizer $normalizer,
    ) {
    }

    public function index(KbArticle $article): int
    {
        $chunks = $this->chunker->chunk($article->body);
        $vectors = $chunks === [] ? [] : $this->embedder->embed(array_map(
            fn (array $chunk) => $chunk['content'],
            $chunks,
        ));

        DB::transaction(function () use ($article, $chunks, $vectors) {
            $article->chunks()->delete();

            // The title is folded into the searchable text so a chunk inherits
            // the topic of its article ("الاسترجاع") even when the body of that
            // particular section never repeats the word.
            $titleNormalized = $this->normalizer->normalize($article->title);

            foreach ($chunks as $index => $chunk) {
                $article->chunks()->create([
                    'position' => $chunk['position'],
                    'content' => $chunk['content'],
                    'content_normalized' => trim($titleNormalized.' '.$chunk['content_normalized']),
                    'token_count' => $chunk['token_count'],
                    'embedding' => $vectors[$index] ?? null,
                    'embedding_dim' => $vectors[$index] ?? null ? $this->embedder->dimensions() : null,
                    'checksum' => $chunk['checksum'],
                ]);
            }

            $article->forceFill([
                'chunk_count' => count($chunks),
                'indexed_at' => now(),
            ])->save();
        });

        return count($chunks);
    }
}
