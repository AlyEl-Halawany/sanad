<?php

namespace App\Services\Channels;

use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Support\Str;

/**
 * Decides whether an inbound message continues an existing conversation.
 *
 * Order of evidence: the In-Reply-To header, then any id in References, then a
 * recent conversation with the same contact whose subject matches once reply
 * prefixes and normalisation are stripped. Anything else opens a new thread.
 */
class ThreadResolver
{
    public function resolve(InboundMessage $inbound, Contact $contact): ?Conversation
    {
        foreach ([$inbound->inReplyToHeader, ...$this->referenceIds($inbound->referencesHeader)] as $header) {
            if (! $header) {
                continue;
            }

            $message = Message::query()
                ->where('message_id_header', $header)
                ->orWhere('external_id', $header)
                ->latest('id')
                ->first();

            if ($message !== null) {
                return $message->conversation;
            }
        }

        return $this->bySubject($inbound, $contact);
    }

    /**
     * @return list<string>
     */
    private function referenceIds(?string $references): array
    {
        if (! $references) {
            return [];
        }

        return array_values(array_filter(preg_split('/\s+/', trim($references)) ?: []));
    }

    private function bySubject(InboundMessage $inbound, Contact $contact): ?Conversation
    {
        $subject = $this->normalizeSubject($inbound->subject);
        if ($subject === '') {
            return null;
        }

        return Conversation::query()
            ->where('contact_id', $contact->id)
            ->where('updated_at', '>=', now()->subDays(14))
            ->orderByDesc('last_message_at')
            ->get()
            ->first(fn (Conversation $conversation) => $this->normalizeSubject($conversation->subject) === $subject);
    }

    public function normalizeSubject(string $subject): string
    {
        $clean = Str::lower(trim($subject));

        $clean = (string) preg_replace('/^\s*((re|fw|fwd|sv|رد|إعادة|تحويل)\s*(\[\d+\])?\s*:\s*)+/iu', '', $clean);
        $clean = (string) preg_replace('/\s+/u', ' ', $clean);

        return trim($clean);
    }
}
