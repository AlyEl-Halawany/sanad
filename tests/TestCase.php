<?php

namespace Tests;

use App\Enums\Channel;
use App\Enums\ConversationStatus;
use App\Enums\Priority;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\SlaPolicy;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function agent(array $attributes = []): User
    {
        return User::factory()->create($attributes + [
            'role' => 'agent',
            'locale' => 'ar',
            'is_active' => true,
        ]);
    }

    protected function supervisor(): User
    {
        return $this->agent(['role' => 'admin']);
    }

    protected function defaultPolicy(): SlaPolicy
    {
        return SlaPolicy::query()->firstOrCreate(
            ['name' => 'قياسية'],
            [
                'first_response_minutes' => 120,
                'resolution_minutes' => 1440,
                'business_hours_only' => true,
                'escalation_grace_minutes' => 15,
                'is_default' => true,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function contact(array $attributes = []): Contact
    {
        $suffix = (string) random_int(100000, 999999);

        return Contact::create($attributes + [
            'name' => 'عبير محمد',
            'email' => "abeer{$suffix}@example.com",
            'phone' => '+2010'.$suffix.'0',
            'company' => 'مؤسسة النور',
            'locale' => 'ar',
            'first_seen_at' => now()->subDay(),
            'last_seen_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function conversation(array $attributes = [], ?Contact $contact = null): Conversation
    {
        $contact ??= $this->contact();

        return Conversation::create($attributes + [
            'reference' => 'SAN-'.str_pad((string) random_int(1, 999999), 5, '0', STR_PAD_LEFT),
            'subject' => 'استفسار عن موعد التوصيل',
            'contact_id' => $contact->id,
            'channel' => Channel::Email,
            'status' => ConversationStatus::Open,
            'priority' => Priority::Normal,
            'sla_policy_id' => $this->defaultPolicy()->id,
            'locale' => 'ar',
            'first_message_at' => now()->subHour(),
            'last_message_at' => now()->subHour(),
            'last_inbound_at' => now()->subHour(),
            'sla_first_response_due_at' => now()->addHours(2),
            'sla_resolution_due_at' => now()->addDay(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function inboundMessage(Conversation $conversation, string $body, array $attributes = []): Message
    {
        return Message::create($attributes + [
            'conversation_id' => $conversation->id,
            'direction' => 'inbound',
            'author_type' => 'contact',
            'contact_id' => $conversation->contact_id,
            'body' => $body,
            'channel' => $conversation->channel->value,
            'sent_at' => now()->subMinutes(30),
        ]);
    }
}
