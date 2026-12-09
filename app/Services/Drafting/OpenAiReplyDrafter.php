<?php

namespace App\Services\Drafting;

use App\Contracts\ReplyDrafter;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiReplyDrafter implements ReplyDrafter
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $apiKey,
        private readonly string $model,
    ) {
    }

    public function provider(): string
    {
        return 'openai';
    }

    public function model(): string
    {
        return $this->model;
    }

    public function draft(DraftRequest $request): string
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('No drafting API key configured.');
        }

        $passages = '';
        foreach ($request->passages as $index => $passage) {
            $passages .= '['.($index + 1).'] '.$passage['title']."\n".$passage['content']."\n\n";
        }

        $language = $request->locale === 'en' ? 'English' : 'Egyptian Arabic';

        $system = "You are a customer support agent. Answer only from the numbered knowledge base passages. "
            ."If the passages do not contain the answer, say that you will check with the team. "
            ."Never invent prices, deadlines or policy. Reply in {$language}. "
            ."Keep it under 160 words, no subject line, no signature block beyond a short closing.";

        $response = Http::withToken($this->apiKey)
            ->acceptJson()
            ->timeout(45)
            ->post(rtrim($this->baseUrl, '/').'/chat/completions', [
                'model' => $this->model,
                'temperature' => 0.2,
                'messages' => [
                    ['role' => 'system', 'content' => $system],
                    ['role' => 'user', 'content' => "Passages:\n\n{$passages}\nCustomer message:\n{$request->question}"],
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Draft request failed: '.$response->status());
        }

        return trim((string) $response->json('choices.0.message.content', ''));
    }
}
