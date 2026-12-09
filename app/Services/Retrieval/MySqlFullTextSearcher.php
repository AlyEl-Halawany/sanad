<?php

namespace App\Services\Retrieval;

use App\Contracts\LexicalSearcher;
use Illuminate\Support\Facades\DB;

/**
 * MySQL 8 FULLTEXT search over the normalised chunk text. The index is created
 * by the knowledge migration, so the column order and the query here must stay
 * in step.
 */
class MySqlFullTextSearcher implements LexicalSearcher
{
    public function search(string $normalizedQuery, int $limit): array
    {
        $query = trim($normalizedQuery);
        if ($query === '') {
            return [];
        }

        $rows = DB::select(
            'select kb_chunks.id as id, match(kb_chunks.content_normalized) against (? in natural language mode) as score
             from kb_chunks
             inner join kb_articles on kb_articles.id = kb_chunks.article_id
             where kb_articles.status = ?
               and match(kb_chunks.content_normalized) against (? in natural language mode) > 0
             order by score desc
             limit ?',
            [$query, 'published', $query, $limit],
        );

        $scores = [];
        foreach ($rows as $row) {
            $scores[(int) $row->id] = (float) $row->score;
        }

        return $scores;
    }
}
