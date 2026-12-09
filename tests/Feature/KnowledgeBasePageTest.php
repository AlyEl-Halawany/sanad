<?php

namespace Tests\Feature;

use App\Models\KbArticle;
use App\Models\KbCategory;
use App\Services\Knowledge\KnowledgeIndexer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KnowledgeBasePageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function article(array $attributes = []): KbArticle
    {
        $category = KbCategory::firstOrCreate(
            ['slug' => 'returns'],
            ['name_ar' => 'الاسترجاع', 'name_en' => 'Returns', 'sort_order' => 1],
        );

        $article = KbArticle::create($attributes + [
            'category_id' => $category->id,
            'slug' => 'returns-policy',
            'locale' => 'ar',
            'title' => 'سياسة الاسترجاع',
            'summary' => 'خلال ١٤ يوماً من الاستلام',
            'body' => "## المدة\nيحق للعميل استرجاع الجهاز خلال ١٤ يوماً.",
            'status' => 'published',
            'published_at' => now(),
        ]);

        app(KnowledgeIndexer::class)->index($article);

        return $article->refresh();
    }

    public function test_the_article_list_shows_the_base_and_its_index_state(): void
    {
        $agent = $this->agent();
        $article = $this->article();

        $this->actingAs($agent)
            ->get('/knowledge')
            ->assertOk()
            ->assertSee('سياسة الاسترجاع')
            ->assertSee((string) $article->chunk_count);
    }

    public function test_the_article_page_shows_the_body_and_its_chunks(): void
    {
        $agent = $this->agent();
        $article = $this->article();

        $this->actingAs($agent)
            ->get(route('kb.show', $article))
            ->assertOk()
            ->assertSee('يحق للعميل استرجاع الجهاز');
    }

    public function test_editing_an_article_reindexes_it(): void
    {
        $agent = $this->agent();
        $article = $this->article();

        $this->actingAs($agent)->get(route('kb.edit', $article))->assertOk();

        $this->actingAs($agent)
            ->put(route('kb.update', $article), [
                'title' => 'سياسة الاسترجاع والاستبدال',
                'summary' => 'خلال ١٤ يوماً من الاستلام',
                'body' => "## المدة\nخلال ١٤ يوماً من الاستلام.\n\n## الاستبدال\nخلال ٣٠ يوماً في حال وجود عيب مصنعي.",
                'status' => 'published',
                'locale' => 'ar',
            ])
            ->assertRedirect(route('kb.show', $article));

        $article->refresh();
        $this->assertSame('سياسة الاسترجاع والاستبدال', $article->title);
        $this->assertGreaterThanOrEqual(1, $article->chunk_count);
        $this->assertStringContainsString('الاستبدال', $article->chunks()->pluck('content')->implode(' '));
        $this->assertNotNull($article->indexed_at);
    }

    public function test_an_article_can_be_reindexed_on_demand(): void
    {
        $agent = $this->agent();
        $article = $this->article();

        $this->actingAs($agent)
            ->post(route('kb.reindex', $article))
            ->assertRedirect();

        $this->assertSame($article->chunks()->count(), $article->refresh()->chunk_count);
    }

    public function test_the_base_can_be_searched(): void
    {
        $agent = $this->agent();
        $this->article();
        $this->article(['slug' => 'delivery-times', 'title' => 'مواعيد التوصيل', 'body' => "## التوصيل\nالتوصيل خلال ٤٨ ساعة."]);

        $this->actingAs($agent)
            ->get('/knowledge?q=التوصيل')
            ->assertOk()
            ->assertSee('مواعيد التوصيل')
            ->assertDontSee('سياسة الاسترجاع');
    }

    public function test_an_inactive_agent_cannot_reach_the_base(): void
    {
        $agent = $this->agent(['is_active' => false]);
        $article = $this->article();

        $this->actingAs($agent)->get(route('kb.show', $article))->assertForbidden();
    }
}
