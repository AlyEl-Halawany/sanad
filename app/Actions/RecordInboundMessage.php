<?php

namespace App\Actions;

use App\Enums\ConversationStatus;
use App\Enums\MessageAuthor;
use App\Enums\MessageDirection;
use App\Enums\Priority;
use App\Events\ConversationCreated;
use App\Events\MessageReceived;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\Channels\InboundMessage;
use App\Services\Channels\ThreadResolver;
use App\Services\Sla\SlaCalculator;
use App\Support\ReferenceNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Single entry point for anything arriving from a channel: deduplicates by
 * channel message id, resolves the thread, appends the message and keeps the
 * conversation's clocks and SLA due dates correct.
 */
class RecordInboundMessage
{
    public function __construct(
        private readonly ThreadResolver $threads,
        private readonly SlaCalculator $sla,
    ) {
    }

    public function handle(InboundMessage $inbound): Conversation
    {
        $existing = Message::query()
            ->where('channel', $inbound->channel->value)
            ->where('external_id', $inbound->externalId)
            ->first();

        if ($existing !== null) {
            return $existing->conversation;
        }

        $conversation = DB::transaction(function () use ($inbound) {
            $contact = $this->contact($inbound);
            $conversation = $this->threads->resolve($inbound, $contact)
                ?? $this->open($inbound, $contact);

            $receivedAt = $inbound->receivedAt ? now()->parse($inbound->receivedAt) : now();

            $conversation->messages()->create([
                'direction' => MessageDirection::Inbound,
                'author_type' => MessageAuthor::Contact,
                'contact_id' => $contact->id,
                'body' => $inbound->body,
                'channel' => $inbound->channel->value,
                'external_id' => $inbound->externalId,
                'message_id_header' => $inbound->messageIdHeader,
                'in_reply_to_header' => $inbound->inReplyToHeader,
                'references_header' => $inbound->referencesHeader,
                'attachments' => $inbound->attachments === [] ? null : $inbound->attachments,
                'sent_at' => $receivedAt,
            ]);

            $wasResolved = in_array($conversation->status, [ConversationStatus::Resolved, ConversationStatus::Closed], true);

            $conversation->forceFill([
                'first_message_at' => $conversation->first_message_at ?? $receivedAt,
                'last_message_at' => $receivedAt,
                'last_inbound_at' => $receivedAt,
                'status' => $wasResolved ? ConversationStatus::Open : $conversation->status,
                'resolved_at' => $wasResolved ? null : $conversation->resolved_at,
                'snoozed_until' => null,
                'reopened_count' => $wasResolved ? $conversation->reopened_count + 1 : $conversation->reopened_count,
            ])->save();

            $contact->forceFill([
                'first_seen_at' => $contact->first_seen_at ?? $receivedAt,
                'last_seen_at' => $receivedAt,
            ])->save();

            return $conversation->refresh();
        });

        $message = $conversation->messages()->latest('id')->first();

        if ($message !== null) {
            MessageReceived::dispatch($conversation, $message);
        }

        return $conversation;
    }

    private function contact(InboundMessage $inbound): Contact
    {
        $email = $inbound->fromEmail ? Str::lower(trim($inbound->fromEmail)) : null;

        $contact = $email !== null
            ? Contact::query()->where('email', $email)->first()
            : null;

        if ($contact === null) {
            $contact = new Contact([
                'name' => $inbound->fromName !== '' ? $inbound->fromName : ($email ?? (string) $inbound->phone),
                'email' => $email,
                'phone' => $inbound->phone,
                'locale' => $inbound->locale ?? 'ar',
            ]);
            $contact->save();
        }

        return $contact;
    }

    private function open(InboundMessage $inbound, Contact $contact): Conversation
    {
        $priority = $this->priorityFor($inbound->subject);

        $conversation = Conversation::create([
            'reference' => ReferenceNumber::next(),
            'subject' => $inbound->subject !== '' ? $inbound->subject : __('inbox.untitled_conversation'),
            'contact_id' => $contact->id,
            'channel' => $inbound->channel->value,
            'status' => ConversationStatus::Open,
            'priority' => $priority,
            'locale' => $inbound->locale ?? $contact->locale ?? 'ar',
            'first_message_at' => $inbound->receivedAt ? now()->parse($inbound->receivedAt) : now(),
        ]);

        $this->sla->apply($conversation);

        ConversationCreated::dispatch($conversation->refresh());

        return $conversation;
    }

    private function priorityFor(string $subject): Priority
    {
        $haystack = Str::lower($subject);

        foreach (['عاجل', 'مستعجل', 'urgent', 'asap', 'فوري'] as $needle) {
            if (str_contains($haystack, $needle)) {
                return Priority::Urgent;
            }
        }

        foreach (['شكوى', 'complaint', 'مشكلة', 'تأخر'] as $needle) {
            if (str_contains($haystack, $needle)) {
                return Priority::High;
            }
        }

        return Priority::Normal;
    }
}
