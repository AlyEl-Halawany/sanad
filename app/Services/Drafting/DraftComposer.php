<?php

namespace App\Services\Drafting;

use App\Contracts\ReplyDrafter;
use App\Events\DraftReady;
use App\Models\Conversation;
use App\Models\ReplyDraft;
use App\Models\User;
use App\Services\Retrieval\HybridRetriever;
use App\Services\Retrieval\RetrievedChunk;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Retrieves evidence for the conversation, has it turned into a reply, and
 * stores the draft together with the citations it was built from. The draft is
 * pushed to the agent panel when it lands.
 */
class DraftComposer
{
    public function __construct(
        private readonly HybridRetriever $retriever,
        private readonly ReplyDrafter $drafter,
    ) {}

    public function compose(Conversation $conversation, ?User $user = null, ?string $instruction = null): ReplyDraft
    {
        $started = microtime(true);
        $conversation->loadMissing(['contact']);
        $question = $this->question($conversation, $instruction);
        $results = $this->retriever->search($question);
        $locale = $conversation->locale ?: app()->getLocale();

        $passages = array_map(fn ($result) => [
            'title' => (string) $result->chunk->article?->title,
            'content' => (string) $result->chunk->content,
        ], $results);

        $request = new DraftRequest($conversation, $question, $passages, $locale, $user?->name);

        try {
            $body = $this->drafter->draft($request);
            $provider = $this->drafter->provider();
            $model = $this->drafter->model();
        } catch (Throwable $exception) {
            Log::warning('Draft generation fell back to the grounded assembler.', [
                'conversation_id' => $conversation->id,
                'error' => $exception->getMessage(),
            ]);

            $fallback = app(GroundedTemplateDrafter::class);
            $body = $fallback->draft($request);
            $provider = $fallback->provider();
            $model = $fallback->model();
        }

        $citations = $this->citations($results);

        $draft = ReplyDraft::create([
            'conversation_id' => $conversation->id,
            'user_id' => $user?->id,
            'body' => $body,
            'provider' => $provider,
            'model' => $model,
            'grounded' => $citations !== [],
            'top_score' => $results === [] ? null : $results[0]->score,
            'citations' => $citations,
            'latency_ms' => (int) round((microtime(true) - $started) * 1000),
        ]);

        DraftReady::dispatch($draft);

        return $draft;
    }

    /**
     * One citation per article, and only passages close to the best match, so
     * the agent is not handed three near-misses from three different articles.
     *
     * @param  list<RetrievedChunk>  $results
     * @return list<array<string, mixed>>
     */
    private function citations(array $results): array
    {
        if ($results === []) {
            return [];
        }

        $floor = $results[0]->score * 0.65;
        $seen = [];
        $citations = [];

        usort($results, fn ($a, $b) => $b->score <=> $a->score);

        foreach ($results as $result) {
            $slug = (string) $result->chunk->article?->slug;
            if ($slug === '' || isset($seen[$slug]) || $result->score < $floor) {
                continue;
            }

            $seen[$slug] = true;
            $citations[] = $result->citation();

            if (count($citations) >= (int) config('sanad.drafts.max_citations')) {
                break;
            }
        }

        return $citations;
    }

    private function question(Conversation $conversation, ?string $instruction): string
    {
        $lastInbound = $conversation->messages()
            ->where('direction', 'inbound')
            ->latest('sent_at')
            ->first();

        $parts = array_filter([
            $conversation->subject,
            $instruction,
            $lastInbound?->body,
        ]);

        return mb_substr(implode("\n", $parts), 0, 2000);
    }
}
