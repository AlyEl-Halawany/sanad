<?php

namespace App\Contracts;

interface EmbeddingProvider
{
    public function name(): string;

    public function model(): string;

    public function dimensions(): int;

    /**
     * @param  list<string>  $texts
     * @return list<list<float>>
     */
    public function embed(array $texts): array;

    /**
     * @param  list<string>  $texts
     * @return list<list<float>>
     */
    public function embedQuery(array $texts): array;
}
