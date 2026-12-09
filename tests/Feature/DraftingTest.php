<?php

namespace Tests\Feature;

use App\Enums\DraftFeedback;
use App\Events\DraftReady;
use App\Jobs\GenerateReplyDraft;
use App\Models\KbArticle;
use App\Models\ReplyDraft;
use App\Services\Drafting\DraftComposer;
use App\Services\Knowledge\KnowledgeIndexer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class DraftingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            ['returns-policy', 'سياسة الاسترجاع والاستبدال', "## المدة\nيحق للعميل استرجاع الجهاز خلال ١٤ يوماً من الاستلام بشرط أن يكون بحالته الأصلية."],
            ['delivery-times', 'مواعيد وشروط التوصيل', "## القاهرة\nالتوصيل خلال ٤٨ ساعة من تأكيد الطلب، ورسوم التوصيل ٧٥ جنيهاً."],
            ['warranty', 'الضمان والصيانة', "## الضمان\nجميع الأجهزة بضمان سنة كاملة ضد عيوب الصناعة."],
        ] as [$slug, $title, $body]) {
            $article = KbArticle::create([
                'slug' => $slug,
                'locale' => 'ar',
                'title' => $title,
                'body' => $body,
                'status' => 'published',
                'published_at' => now(),
            ]);
            app(KnowledgeIndexer::class)->index($article);
        }
    }

    public function test_it_composes_a_grounded_draft_with_citations(): void
    {
        Event::fake([DraftReady::class]);

        $agent = $this->agent();
        $conversation = $this->conversation();
        $this->inboundMessage($conversation, 'محتاجة أرجّع الجهاز، ينفع بعد أسبوعين من الاستلام؟');

        $draft = app(DraftComposer::class)->compose($conversation, $agent);

        $this->assertTrue($draft->grounded);
        $this->assertNotEmpty($draft->citations);
        $firstCitation = (array) $draft->citations[0];
        $this->assertSame('returns-policy', $firstCitation['article_slug']);
        $this->assertStringContainsString('١٤', $draft->body);
        $this->assertSame($agent->id, $draft->user_id);
        $this->assertGreaterThanOrEqual(0, $draft->latency_ms);

        Event::assertDispatched(DraftReady::class, fn ($event) => $event->draft->id === $draft->id);
    }

    public function test_citations_are_one_per_article_and_capped(): void
    {
        $conversation = $this->conversation();
        $this->inboundMessage($conversation, 'التوصيل والاسترجاع والضمان، عايزة أعرف كل حاجة');

        $draft = app(DraftComposer::class)->compose($conversation);

        $slugs = array_column((array) $draft->citations, 'article_slug');

        $this->assertSame($slugs, array_values(array_unique($slugs)));
        $this->assertLessThanOrEqual((int) config('sanad.drafts.max_citations'), count($slugs));
    }

    public function test_an_ungrounded_question_still_produces_a_draft_flagged_as_such(): void
    {
        $conversation = $this->conversation(['subject' => 'استفسار']);
        $this->inboundMessage($conversation, 'بتحبوا القهوة السادة ولا باللبن؟');

        $draft = app(DraftComposer::class)->compose($conversation);

        $this->assertSame([], $draft->citations);
        $this->assertFalse($draft->grounded);
        $this->assertNotSame('', trim($draft->body));
    }

    public function test_the_endpoint_queues_the_job_and_the_job_writes_the_draft(): void
    {
        Queue::fake();

        $agent = $this->agent();
        $conversation = $this->conversation();
        $this->inboundMessage($conversation, 'كام رسوم التوصيل في القاهرة؟');

        $this->actingAs($agent)
            ->postJson(route('inbox.drafts.store', $conversation), ['instruction' => 'اختصر'])
            ->assertStatus(202);

        Queue::assertPushed(GenerateReplyDraft::class);

        (new GenerateReplyDraft($conversation->id, $agent->id))->handle(app(DraftComposer::class));

        $this->assertSame(1, ReplyDraft::where('conversation_id', $conversation->id)->count());
    }

    public function test_the_agent_can_rate_a_draft(): void
    {
        $agent = $this->agent();
        $conversation = $this->conversation();
        $draft = ReplyDraft::create([
            'conversation_id' => $conversation->id,
            'user_id' => $agent->id,
            'body' => 'مسودة',
            'provider' => 'grounded',
            'model' => 'template-v1',
            'grounded' => false,
        ]);

        $this->actingAs($agent)
            ->post(route('inbox.drafts.feedback', [$conversation, $draft]), ['feedback' => 'edited'])
            ->assertRedirect();

        $this->assertSame(DraftFeedback::Edited, $draft->refresh()->feedback);
    }
}
