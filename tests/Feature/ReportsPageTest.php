<?php

namespace Tests\Feature;

use App\Models\EvaluationRun;
use App\Models\KbArticle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_report_renders_volume_sla_and_agent_breakdown(): void
    {
        $agent = $this->agent(['name' => 'سارة منصور']);
        $resolved = $this->conversation([
            'assignee_id' => $agent->id,
            'status' => 'resolved',
            'resolved_at' => now()->subHour(),
            'first_response_at' => now()->subHours(2),
            'first_message_at' => now()->subDay(),
            'last_message_at' => now()->subDay(),
        ]);
        $resolved->forceFill(['created_at' => now()->subDay()])->save();
        $this->inboundMessage($resolved, 'استفسار تم الرد عليه');

        EvaluationRun::create([
            'dataset' => 'golden_questions.json',
            'k' => 5,
            'question_count' => 26,
            'recall_at_k' => 0.9615,
            'mrr' => 0.8750,
            'citation_precision' => 0.3333,
            'ran_at' => now(),
            'details' => [],
        ]);

        KbArticle::create([
            'slug' => 'returns-policy',
            'locale' => 'ar',
            'title' => 'سياسة الاسترجاع',
            'body' => 'محتوى',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->actingAs($agent)
            ->get('/reports')
            ->assertOk()
            ->assertSee('سارة منصور');
    }

    public function test_the_window_can_be_switched(): void
    {
        $agent = $this->agent();

        foreach ([7, 30, 90] as $days) {
            $this->actingAs($agent)->get('/reports?days='.$days)->assertOk();
        }

        $this->actingAs($agent)->get('/reports?days=13')->assertOk();
    }
}
