<?php

namespace Tests\Feature;

use App\Enums\Channel;
use App\Enums\ConversationStatus;
use App\Enums\MessageAuthor;
use App\Enums\MessageDirection;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InboxPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $this->get('/inbox')->assertRedirect(route('login'));
        $this->get('/knowledge')->assertRedirect(route('login'));
        $this->get('/reports')->assertRedirect(route('login'));
    }

    public function test_the_two_pane_inbox_lists_conversations_and_opens_one(): void
    {
        $agent = $this->agent();
        $conversation = $this->conversation(['subject' => 'الطلب متأخر عن الموعد']);
        $this->inboundMessage($conversation, 'الطلب متأخر، محتاجة أعرف إمتى يوصل.');

        $this->actingAs($agent)
            ->get('/inbox')
            ->assertOk()
            ->assertSee('الطلب متأخر عن الموعد')
            ->assertSee('عبير محمد');

        $this->actingAs($agent)
            ->get(route('inbox.show', $conversation))
            ->assertOk()
            ->assertSee('الطلب متأخر، محتاجة أعرف إمتى يوصل.');
    }

    public function test_the_thread_and_row_partials_render_for_live_updates(): void
    {
        $agent = $this->agent();
        $conversation = $this->conversation();
        $this->inboundMessage($conversation, 'رسالة للاختبار');

        $this->actingAs($agent)->get(route('inbox.thread', $conversation))->assertOk()->assertSee('رسالة للاختبار');
        $this->actingAs($agent)->get(route('inbox.row', $conversation))->assertOk();
    }

    public function test_replying_marks_the_first_response_and_stops_the_clock(): void
    {
        $agent = $this->agent();
        $conversation = $this->conversation(['sla_first_response_due_at' => now()->addHour()]);

        $this->actingAs($agent)
            ->post(route('inbox.replies.store', $conversation), ['body' => 'أهلاً بيك، الطلب في الطريق وهيوصلك بكرة.'])
            ->assertRedirect(route('inbox.show', $conversation));

        $conversation->refresh();
        $this->assertNotNull($conversation->first_response_at);
        $this->assertSame($agent->id, $conversation->assignee_id);
        $this->assertSame(1, $conversation->messages()->where('direction', 'outbound')->count());
    }

    public function test_an_internal_note_is_stored_without_reaching_the_customer(): void
    {
        $agent = $this->agent();
        $conversation = $this->conversation();

        $this->actingAs($agent)
            ->post(route('inbox.notes.store', $conversation), ['body' => 'العميل طلب استثناء من سياسة الاسترجاع.'])
            ->assertRedirect();

        $note = $conversation->messages()->firstOrFail();
        $this->assertSame(MessageAuthor::Agent, $note->author_type);
        $this->assertSame(MessageDirection::Note, $note->direction);
        $this->assertSame(0, $conversation->messages()->where('direction', MessageDirection::Outbound->value)->count());
    }

    public function test_status_can_be_snoozed_and_resolved(): void
    {
        $agent = $this->agent();
        $conversation = $this->conversation();

        $this->actingAs($agent)
            ->post(route('inbox.status.store', $conversation), ['status' => 'snoozed', 'snooze_hours' => 48])
            ->assertRedirect();

        $conversation->refresh();
        $this->assertSame(ConversationStatus::Snoozed, $conversation->status);
        $this->assertNotNull($conversation->snoozed_until);

        $this->actingAs($agent)
            ->post(route('inbox.status.store', $conversation), ['status' => 'resolved'])
            ->assertRedirect();

        $this->assertSame(ConversationStatus::Resolved, $conversation->refresh()->status);
        $this->assertNotNull($conversation->resolved_at);
    }

    public function test_a_conversation_can_be_assigned_and_tagged(): void
    {
        $agent = $this->agent();
        $conversation = $this->conversation();

        $this->actingAs($agent)
            ->post(route('inbox.assignee.store', $conversation), ['assignee_id' => $agent->id])
            ->assertRedirect();

        $this->assertSame($agent->id, $conversation->refresh()->assignee_id);

        $this->actingAs($agent)
            ->post(route('inbox.tags.store', $conversation), ['name' => 'توصيل'])
            ->assertRedirect();

        $tag = Tag::firstOrFail();
        $this->assertTrue($conversation->refresh()->tags->contains($tag));

        $this->actingAs($agent)
            ->delete(route('inbox.tags.destroy', [$conversation, $tag]))
            ->assertRedirect();

        $this->assertFalse($conversation->refresh()->tags->contains($tag));
    }

    public function test_the_agent_can_switch_the_interface_language(): void
    {
        $agent = $this->agent();

        $this->actingAs($agent)
            ->post(route('locale.update'), ['locale' => 'en'])
            ->assertRedirect();

        $this->assertSame('en', $agent->refresh()->locale);
    }

    public function test_the_inbox_filters_by_status_and_search(): void
    {
        $agent = $this->agent();
        $this->conversation(['subject' => 'استفسار عن الضمان']);
        $this->conversation(['subject' => 'مشكلة في الفاتورة', 'status' => ConversationStatus::Resolved, 'resolved_at' => now()]);

        $this->actingAs($agent)
            ->get('/inbox?view=resolved')
            ->assertOk()
            ->assertSee('مشكلة في الفاتورة')
            ->assertDontSee('استفسار عن الضمان');

        $this->actingAs($agent)
            ->get('/inbox?q=الضمان')
            ->assertOk()
            ->assertSee('استفسار عن الضمان')
            ->assertDontSee('مشكلة في الفاتورة');
    }

    public function test_a_web_form_conversation_shows_its_channel(): void
    {
        $agent = $this->agent();
        $this->conversation(['channel' => Channel::WebForm, 'subject' => 'رسالة من نموذج الموقع']);

        $this->actingAs($agent)
            ->get('/inbox')
            ->assertOk()
            ->assertSee('رسالة من نموذج الموقع');
    }
}
