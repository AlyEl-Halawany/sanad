<?php

namespace Tests\Feature;

use App\Events\SlaBreached;
use App\Models\SlaEscalation;
use App\Services\Sla\SlaCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class SlaEscalationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_calculator_sets_both_clocks_from_the_policy(): void
    {
        $policy = $this->defaultPolicy();
        $conversation = $this->conversation([
            'sla_policy_id' => null,
            'sla_first_response_due_at' => null,
            'sla_resolution_due_at' => null,
            'first_message_at' => now()->setTime(10, 0),
        ]);

        app(SlaCalculator::class)->apply($conversation, $policy);

        $conversation->refresh();
        $this->assertSame($policy->id, $conversation->sla_policy_id);
        $this->assertNotNull($conversation->sla_first_response_due_at);
        $this->assertNotNull($conversation->sla_resolution_due_at);
        $this->assertTrue($conversation->sla_first_response_due_at->lessThan($conversation->sla_resolution_due_at));
    }

    public function test_an_overdue_conversation_is_escalated_once(): void
    {
        Event::fake([SlaBreached::class]);

        $supervisor = $this->supervisor();
        $conversation = $this->conversation([
            'sla_first_response_due_at' => now()->subHours(3),
            'sla_resolution_due_at' => now()->addDay(),
        ]);

        $this->artisan('sla:escalate')->assertSuccessful();

        $escalation = SlaEscalation::firstOrFail();
        $this->assertSame($conversation->id, $escalation->conversation_id);
        $this->assertSame($supervisor->id, $escalation->escalated_to);
        $this->assertNotNull($conversation->refresh()->first_response_breached_at);

        Event::assertDispatched(SlaBreached::class);

        $this->artisan('sla:escalate')->assertSuccessful();

        $this->assertSame(1, SlaEscalation::count());
    }

    public function test_a_conversation_answered_in_time_is_left_alone(): void
    {
        $conversation = $this->conversation([
            'sla_first_response_due_at' => now()->subHour(),
            'first_response_at' => now()->subHours(2),
        ]);

        $this->artisan('sla:escalate')->assertSuccessful();

        $this->assertSame(0, SlaEscalation::count());
        $this->assertNull($conversation->refresh()->first_response_breached_at);
    }

    public function test_snoozed_conversations_wake_up_when_the_snooze_expires(): void
    {
        $conversation = $this->conversation([
            'status' => 'snoozed',
            'snoozed_until' => now()->subMinutes(5),
        ]);

        $this->artisan('sanad:snooze-wake')->assertSuccessful();

        $this->assertSame('open', $conversation->refresh()->status->value);
        $this->assertNull($conversation->snoozed_until);
    }
}
