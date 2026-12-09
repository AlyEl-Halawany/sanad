<?php

namespace App\Services\Retrieval;

use App\Contracts\EmbeddingProvider;
use App\Contracts\LexicalSearcher;
use App\Models\KbChunk;
use App\Services\Knowledge\ArabicNormalizer;
use Illuminate\Support\Collection;

/**
 * Hybrid retrieval: a lexical pass (FULLTEXT on MySQL, tf-idf on SQLite) and a
 * vector pass over the chunk embeddings, fused with reciprocal rank fusion.
 *
 * The vector pass loads the published chunk embeddings and scores them in PHP.
 * That is deliberate for a knowledge base of this size (hundreds to low
 * thousands of chunks) and keeps the retrieval path identical on SQLite and
 * MySQL. A deployment that outgrows it can move the cosine step behind the same
 * interface without touching callers.
 */
class HybridRetriever
{
    public function __construct(
        private readonly LexicalSearcher $lexical,
        private readonly EmbeddingProvider $embedder,
        private readonly ArabicNormalizer $normalizer,
    ) {}

    /**
     * @return list<RetrievedChunk>
     */
    public function search(string $query, ?int $k = null, ?float $minScore = null): array
    {
        $k ??= (int) config('sanad.retrieval.k');
        $minScore ??= (float) config('sanad.retrieval.min_score');
        $pool = (int) config('sanad.retrieval.candidate_pool');
        $rrfK = (int) config('sanad.retrieval.rrf_k');
        $lexicalWeight = (float) config('sanad.retrieval.lexical_weight', 0.6);

        $normalized = $this->normalizer->normalize($query);
        if ($normalized === '') {
            return [];
        }

        $lexicalScores = $this->lexical->search($normalized, $pool);
        $semanticScores = $this->semanticScores($query, $pool);

        if ($lexicalScores === [] && $semanticScores === []) {
            return [];
        }

        $lexicalRanks = $this->ranks($lexicalScores);
        $semanticRanks = $this->ranks($semanticScores);
        $maxLexical = $lexicalScores === [] ? 0.0 : max($lexicalScores);

        $ids = array_values(array_unique(array_merge(array_keys($lexicalScores), array_keys($semanticScores))));
        $scored = [];

        foreach ($ids as $id) {
            $lexical = isset($lexicalScores[$id]) && $maxLexical > 0 ? $lexicalScores[$id] / $maxLexical : 0.0;
            $rrf = 0.0;
            if (isset($lexicalRanks[$id])) {
                $rrf += 1 / ($rrfK + $lexicalRanks[$id]);
            }
            if (isset($semanticRanks[$id])) {
                $rrf += 1 / ($rrfK + $semanticRanks[$id]);
            }

            // The two evidence streams are normalised to their best hit for
            // ranking, but the score the caller sees keeps the vector side at
            // its absolute cosine, so `min_score` still rejects a question that
            // shares nothing with the knowledge base instead of always promoting
            // the least-bad chunk.
            $semanticAbsolute = $semanticScores[$id] ?? 0.0;

            $scored[] = [
                'id' => $id,
                'score' => round($lexicalWeight * $lexical + (1 - $lexicalWeight) * $semanticAbsolute, 4),
                'lexical' => round($lexical, 4),
                'semantic' => round($semanticAbsolute, 4),
                'rrf' => $rrf,
                'lexical_rank' => $lexicalRanks[$id] ?? null,
                'semantic_rank' => $semanticRanks[$id] ?? null,
            ];
        }

        usort($scored, fn (array $a, array $b) => [$b['rrf'], $b['score']] <=> [$a['rrf'], $a['score']]);

        $top = array_slice($scored, 0, max($k * 3, $k));
        $top = array_values(array_filter($top, fn (array $row) => $row['score'] >= $minScore));
        $top = array_slice($top, 0, $k);

        if ($top === []) {
            return [];
        }

        $chunks = KbChunk::query()
            ->with('article')
            ->whereIn('id', array_column($top, 'id'))
            ->get()
            ->keyBy('id');

        $results = [];
        foreach ($top as $row) {
            $chunk = $chunks->get($row['id']);
            if (! $chunk instanceof KbChunk || $chunk->article === null) {
                continue;
            }

            $results[] = new RetrievedChunk(
                $chunk,
                $row['score'],
                $row['lexical'],
                $row['semantic'],
                $row['lexical_rank'],
                $row['semantic_rank'],
            );
        }

        return $results;
    }

    /**
     * @return array<int, float>
     */
    private function semanticScores(string $query, int $limit): array
    {
        $queryVector = $this->embedder->embedQuery([$query])[0] ?? null;
        if ($queryVector === null) {
            return [];
        }

        $scores = [];
        $this->publishedChunks()->each(function (KbChunk $chunk) use ($queryVector, &$scores) {
            $score = CosineSimilarity::between($queryVector, $chunk->embedding);
            if ($score > 0.0) {
                $scores[$chunk->id] = round($score, 4);
            }
        });

        arsort($scores);

        return array_slice($scores, 0, $limit, true);
    }

    /**
     * @return Collection<int, KbChunk>
     */
    private function publishedChunks(): Collection
    {
        return KbChunk::query()
            ->whereNotNull('embedding')
            ->whereHas('article', fn ($q) => $q->where('status', 'published'))
            ->get(['id', 'article_id', 'embedding']);
    }

    /**
     * @param  array<int, float>  $scores
     * @return array<int, int>
     */
    private function ranks(array $scores): array
    {
        $ranks = [];
        $rank = 1;
        foreach (array_keys($scores) as $id) {
            $ranks[$id] = $rank++;
        }

        return $ranks;
    }
}
