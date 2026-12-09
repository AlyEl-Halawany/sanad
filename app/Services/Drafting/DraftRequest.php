<?php

namespace App\Services\Drafting;

use App\Models\Conversation;

class DraftRequest
{
    /**
     * @param  list<array{title:string, content:string}>  $passages
     */
    public function __construct(
        public readonly Conversation $conversation,
        public readonly string $question,
        public readonly array $passages,
        public readonly string $locale,
        public readonly ?string $agentName = null,
    ) {
    }
}
