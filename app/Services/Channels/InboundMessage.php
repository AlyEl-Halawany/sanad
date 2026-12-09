<?php

namespace App\Services\Channels;

use App\Enums\Channel;

/**
 * Channel-neutral inbound message. Every channel adapter produces one of these
 * and the inbox only ever sees this shape.
 */
class InboundMessage
{
    /**
     * @param  list<array{filename:string, mime_type:?string, byte_size:int}>  $attachments
     */
    public function __construct(
        public readonly Channel $channel,
        public readonly string $fromName,
        public readonly ?string $fromEmail,
        public readonly ?string $phone,
        public readonly string $subject,
        public readonly string $body,
        public readonly string $externalId,
        public readonly ?string $messageIdHeader = null,
        public readonly ?string $inReplyToHeader = null,
        public readonly ?string $referencesHeader = null,
        public readonly array $attachments = [],
        public readonly ?string $locale = null,
        public readonly ?\DateTimeInterface $receivedAt = null,
    ) {
    }
}
