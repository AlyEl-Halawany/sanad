<?php

namespace App\Services\Retrieval;

use App\Contracts\LexicalSearcher;
use App\Services\Knowledge\ArabicNormalizer;
use Illuminate\Support\Facades\DB;

/**
 * Lexical scoring for SQLite (tests and the local demo). Scores are tf-idf over
 * the normalised chunk text. MySQL uses a FULLTEXT index instead; see
 * MySqlFullTextSearcher.
 */
class SqliteLexicalSearcher implements LexicalSearcher
{
    public function __construct(private readonly ArabicNormalizer $normalizer)
    {
    }

    public function search(string $normalizedQuery, int $limit): array
    {
        $terms = array_values(array_unique(preg_split('/\s+/u', $normalizedQuery) ?: []));
        $terms = array_values(array_filter($terms, fn (string $t) => mb_strlen($t) > 1));

        if ($terms === []) {
            return [];
        }

        $rows = DB::table('kb_chunks')
            ->join('kb_articles', 'kb_articles.id', '=', 'kb_chunks.article_id')
            ->where('kb_articles.status', 'published')
            ->select('kb_chunks.id', 'kb_chunks.content_normalized')
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $documentFrequency = array_fill_keys($terms, 0);
        $tokenised = [];

        foreach ($rows as $row) {
            $tokens = array_count_values(preg_split('/\s+/u', (string) $row->content_normalized) ?: []);
            $tokenised[$row->id] = $tokens;
            foreach ($terms as $term) {
                if (isset($tokens[$term])) {
                    $documentFrequency[$term]++;
                }
            }
        }

        $total = $rows->count();
        $scores = [];

        foreach ($tokenised as $chunkId => $tokens) {
            $score = 0.0;
            foreach ($terms as $term) {
                if (! isset($tokens[$term])) {
                    continue;
                }

                $tf = $tokens[$term];
                $idf = log(1 + ($total / max(1, $documentFrequency[$term])));
                $score += (1 + log($tf)) * $idf;
            }

            if ($score > 0) {
                $scores[$chunkId] = round($score, 4);
            }
        }

        arsort($scores);

        return array_slice($scores, 0, $limit, true);
    }
}
