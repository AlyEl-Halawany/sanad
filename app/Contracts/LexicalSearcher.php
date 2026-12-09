<?php

namespace App\Contracts;

interface LexicalSearcher
{
    /**
     * @return array<int, float> chunk id => lexical score, ordered by score desc
     */
    public function search(string $normalizedQuery, int $limit): array;
}
