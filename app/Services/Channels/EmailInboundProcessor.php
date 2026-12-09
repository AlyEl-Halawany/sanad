<?php

namespace App\Services\Channels;

use App\Actions\RecordInboundMessage;
use App\Enums\Channel;
use App\Models\Conversation;

/**
 * Turns the parsed inbound-email webhook payload (the shape our mail provider
 * posts) into a conversation message.
 */
class EmailInboundProcessor
{
    public function __construct(private readonly RecordInboundMessage $recorder)
    {
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function process(array $payload): Conversation
    {
        /** @var list<array{filename:string, mime_type:?string, byte_size:int}> $attachments */
        $attachments = array_map(fn (array $attachment) => [
            'filename' => (string) ($attachment['filename'] ?? 'attachment'),
            'mime_type' => $attachment['mime_type'] ?? null,
            'byte_size' => (int) ($attachment['byte_size'] ?? 0),
        ], (array) ($payload['attachments'] ?? []));

        $inbound = new InboundMessage(
            channel: Channel::Email,
            fromName: (string) ($payload['from_name'] ?? ''),
            fromEmail: (string) ($payload['from_email'] ?? ''),
            phone: $payload['phone'] ?? null,
            subject: (string) ($payload['subject'] ?? ''),
            body: (string) ($payload['body'] ?? ''),
            externalId: (string) $payload['message_id'],
            messageIdHeader: $payload['message_id_header'] ?? null,
            inReplyToHeader: $payload['in_reply_to'] ?? null,
            referencesHeader: $payload['references'] ?? null,
            attachments: $attachments,
            locale: $payload['locale'] ?? null,
            receivedAt: isset($payload['received_at']) ? new \DateTimeImmutable((string) $payload['received_at']) : null,
        );

        return $this->recorder->handle($inbound);
    }
}
