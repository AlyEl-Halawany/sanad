<?php

namespace App\Services\Retrieval;

use App\Models\KbChunk;

class RetrievedChunk
{
    public function __construct(
        public readonly KbChunk $chunk,
        public readonly float $score,
        public readonly float $lexicalScore,
        public readonly float $semanticScore,
        public readonly ?int $lexicalRank,
        public readonly ?int $semanticRank,
    ) {}

    public function articleTitle(): string
    {
        return (string) $this->chunk->article?->title;
    }

    /**
     * @return array<string, mixed>
     */
    public function citation(): array
    {
        return [
            'chunk_id' => $this->chunk->id,
            'article_id' => $this->chunk->article_id,
            'article_slug' => $this->chunk->article?->slug,
            'title' => $this->articleTitle(),
            'position' => $this->chunk->position,
            'quote' => $this->excerpt(220),
            'score' => round($this->score, 4),
            'lexical_rank' => $this->lexicalRank,
            'semantic_rank' => $this->semanticRank,
        ];
    }

    public function excerpt(int $length = 220): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $this->chunk->content));

        return mb_strlen($text) <= $length ? $text : mb_substr($text, 0, $length).'…';
    }
}
