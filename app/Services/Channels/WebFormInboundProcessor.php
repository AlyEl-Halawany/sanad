<?php

namespace App\Services\Channels;

use App\Actions\RecordInboundMessage;
use App\Enums\Channel;
use App\Models\Conversation;
use Illuminate\Support\Str;

class WebFormInboundProcessor
{
    public function __construct(private readonly RecordInboundMessage $recorder)
    {
    }

    /**
     * @param  array{name:string, email:?string, phone:?string, subject:string, message:string, locale?:string}  $payload
     */
    public function process(array $payload): Conversation
    {
        $subject = trim($payload['subject']) !== '' ? $payload['subject'] : mb_substr($payload['message'], 0, 60);

        $inbound = new InboundMessage(
            channel: Channel::WebForm,
            fromName: (string) $payload['name'],
            fromEmail: $payload['email'] ?? null,
            phone: $payload['phone'] ?? null,
            subject: $subject,
            body: (string) $payload['message'],
            externalId: 'form_'.Str::ulid()->toBase32(),
            locale: $payload['locale'] ?? null,
            receivedAt: new \DateTimeImmutable,
        );

        return $this->recorder->handle($inbound);
    }
}
