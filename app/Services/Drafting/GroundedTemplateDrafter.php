<?php

namespace App\Services\Drafting;

use App\Contracts\ReplyDrafter;

/**
 * The default drafter. It does not invent prose: it assembles the reply from
 * the retrieved passages, so every sentence in the draft traces back to a
 * citation the agent can open. No key, no network, no hallucinated policy.
 *
 * Teams that want a model-written draft set SANAD_DRAFT_PROVIDER=openai and get
 * the same pipeline with OpenAiReplyDrafter at the end of it.
 */
class GroundedTemplateDrafter implements ReplyDrafter
{
    public function provider(): string
    {
        return 'grounded';
    }

    public function model(): string
    {
        return 'passage-assembler';
    }

    public function draft(DraftRequest $request): string
    {
        $passages = array_values(array_filter(
            $request->passages,
            fn (array $passage) => trim($passage['content']) !== '',
        ));

        if ($passages === []) {
            return $this->fallback($request);
        }

        $body = $this->lead($passages[0]['content']);
        $second = $passages[1]['content'] ?? null;
        $extra = $second !== null && $second !== $passages[0]['content'] ? $this->lead($second) : null;

        return $request->locale === 'en'
            ? $this->english($request, $body, $extra)
            : $this->arabic($request, $body, $extra);
    }

    private function arabic(DraftRequest $request, string $body, ?string $extra): string
    {
        $name = $this->firstName($request->conversation->contact?->name);
        $agent = $request->agentName ?? __('inbox.agent_team');

        $lines = [
            'مرحباً '.($name !== '' ? $name : 'عميلنا العزيز').'،',
            '',
            'شكراً لتواصلك معنا. بخصوص استفسارك:',
            '',
            $body,
        ];

        if ($extra !== null) {
            $lines[] = '';
            $lines[] = $extra;
        }

        $lines[] = '';
        $lines[] = 'لو فيه أي تفاصيل إضافية محتاجها، رد على الرسالة دي وهنكمل معاك.';
        $lines[] = '';
        $lines[] = 'تحياتي،';
        $lines[] = $agent;

        return implode("\n", $lines);
    }

    private function english(DraftRequest $request, string $body, ?string $extra): string
    {
        $name = $this->firstName($request->conversation->contact?->name);
        $agent = $request->agentName ?? __('inbox.agent_team');

        $lines = [
            'Hi '.($name !== '' ? $name : 'there').',',
            '',
            'Thanks for getting in touch. On your question:',
            '',
            $body,
        ];

        if ($extra !== null) {
            $lines[] = '';
            $lines[] = $extra;
        }

        $lines[] = '';
        $lines[] = 'If anything is still unclear, reply to this message and I will pick it up.';
        $lines[] = '';
        $lines[] = 'Best regards,';
        $lines[] = $agent;

        return implode("\n", $lines);
    }

    private function fallback(DraftRequest $request): string
    {
        return $request->locale === 'en'
            ? "Hi,\n\nThanks for reaching out. I want to check this one with the team before giving you an answer, so I do not send you something inaccurate. I will come back to you on this thread."
            : "مرحباً،\n\nشكراً لتواصلك معنا. محتاج أراجع النقطة دي مع الفريق قبل ما أرد عليك بمعلومة مؤكدة، وهرد عليك على نفس المحادثة.";
    }

    /** First two sentences of a passage, cleaned of markdown noise. */
    private function lead(string $content): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $content));
        $text = (string) preg_replace('/^#+\s*/u', '', $text);

        $sentences = preg_split('/(?<=[.!?؟])\s+/u', $text) ?: [$text];
        $lead = implode(' ', array_slice($sentences, 0, 2));

        return trim($lead);
    }

    private function firstName(?string $name): string
    {
        if ($name === null || trim($name) === '') {
            return '';
        }

        $parts = preg_split('/\s+/u', trim($name)) ?: [];

        return (string) ($parts[0] ?? '');
    }
}
