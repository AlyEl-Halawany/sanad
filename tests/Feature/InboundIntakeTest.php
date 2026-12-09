<?php

namespace Tests\Feature;

use App\Enums\Channel;
use App\Enums\ConversationStatus;
use App\Enums\Priority;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InboundIntakeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('sanad.webhook.secret', 'test-secret');
        $this->defaultPolicy();
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{0: string, 1: array<string, string>}
     */
    private function signed(array $payload): array
    {
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $timestamp = (string) now()->getTimestamp();

        return [
            $body,
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_SANAD_TIMESTAMP' => $timestamp,
                'HTTP_X_SANAD_SIGNATURE' => hash_hmac('sha256', $timestamp.'.'.$body, 'test-secret'),
            ],
        ];
    }

    public function test_it_rejects_an_unsigned_payload(): void
    {
        $this->postJson('/api/inbound/email', ['message_id' => 'abc'])->assertStatus(401);

        $this->assertSame(0, Conversation::count());
    }

    public function test_it_rejects_a_stale_signature(): void
    {
        $body = json_encode(['message_id' => 'abc', 'from_email' => 'a@b.test', 'body' => 'hi']);
        $timestamp = (string) now()->subHour()->getTimestamp();

        $this->call('POST', '/api/inbound/email', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SANAD_TIMESTAMP' => $timestamp,
            'HTTP_X_SANAD_SIGNATURE' => hash_hmac('sha256', $timestamp.'.'.$body, 'test-secret'),
        ], $body)->assertStatus(401);
    }

    public function test_it_opens_a_conversation_with_an_sla_clock(): void
    {
        [$body, $headers] = $this->signed([
            'message_id' => 'msg-1',
            'from_email' => 'abeer@example.com',
            'from_name' => 'عبير محمد',
            'subject' => 'استفسار عن موعد التوصيل',
            'body' => 'الطلب متأخر، محتاجة أعرف إمتى يوصل.',
        ]);

        $this->call('POST', '/api/inbound/email', [], [], [], $headers, $body)->assertStatus(202);

        $conversation = Conversation::firstOrFail();

        $this->assertSame('SAN-00001', $conversation->reference);
        $this->assertSame(ConversationStatus::Open, $conversation->status);
        $this->assertSame(Channel::Email, $conversation->channel);
        $this->assertNotNull($conversation->sla_first_response_due_at);
        $this->assertSame(1, $conversation->messages()->count());
    }

    public function test_it_is_idempotent_on_the_channel_message_id(): void
    {
        $payload = [
            'message_id' => 'msg-dup',
            'from_email' => 'abeer@example.com',
            'from_name' => 'عبير محمد',
            'subject' => 'استفسار',
            'body' => 'رسالة أولى',
        ];

        [$body, $headers] = $this->signed($payload);
        $this->call('POST', '/api/inbound/email', [], [], [], $headers, $body)->assertStatus(202);
        $this->call('POST', '/api/inbound/email', [], [], [], $headers, $body)->assertStatus(202);

        $this->assertSame(1, Conversation::count());
        $this->assertSame(1, Message::count());
    }

    public function test_a_reply_threads_onto_the_existing_conversation(): void
    {
        [$body, $headers] = $this->signed([
            'message_id' => 'msg-root',
            'message_id_header' => '<root@mail.example>',
            'from_email' => 'abeer@example.com',
            'from_name' => 'عبير محمد',
            'subject' => 'استفسار عن التوصيل',
            'body' => 'الرسالة الأولى',
        ]);
        $this->call('POST', '/api/inbound/email', [], [], [], $headers, $body);

        [$body, $headers] = $this->signed([
            'message_id' => 'msg-reply',
            'in_reply_to' => '<root@mail.example>',
            'from_email' => 'abeer@example.com',
            'from_name' => 'عبير محمد',
            'subject' => 'Re: استفسار عن التوصيل',
            'body' => 'متابعة على نفس الطلب',
        ]);
        $this->call('POST', '/api/inbound/email', [], [], [], $headers, $body)->assertStatus(202);

        $this->assertSame(1, Conversation::count());
        $this->assertSame(2, Message::count());
    }

    public function test_an_urgent_subject_raises_the_priority_and_attachments_are_kept(): void
    {
        [$body, $headers] = $this->signed([
            'message_id' => 'msg-urgent',
            'from_email' => 'mostafa@example.com',
            'from_name' => 'مصطفى كامل',
            'subject' => 'عاجل: الجهاز وصل مكسور',
            'body' => 'الكرتونة مفتوحة والزجاج مكسور.',
            'attachments' => [
                ['filename' => 'damage.jpg', 'mime_type' => 'image/jpeg', 'byte_size' => 204800],
            ],
        ]);

        $this->call('POST', '/api/inbound/email', [], [], [], $headers, $body)->assertStatus(202);

        $conversation = Conversation::firstOrFail();
        $this->assertSame(Priority::Urgent, $conversation->priority);
        $attachments = (array) $conversation->messages()->first()->attachments;
        $this->assertSame('damage.jpg', $attachments[0]['filename']);
    }

    public function test_the_public_support_form_opens_a_conversation(): void
    {
        $this->post('/support', [
            'name' => 'داليا حسن',
            'email' => 'dalia@example.com',
            'subject' => 'استلام من الفرع',
            'message' => 'ممكن أستلم الطلب من فرع سموحة؟',
        ])->assertRedirect(route('support.received'));

        $this->assertSame(Channel::WebForm, Conversation::firstOrFail()->channel);
    }
}
