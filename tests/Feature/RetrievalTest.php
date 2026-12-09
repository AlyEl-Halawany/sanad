<?php

namespace Tests\Feature;

use App\Models\KbArticle;
use App\Services\Evaluation\RetrievalEvaluator;
use App\Services\Knowledge\KnowledgeIndexer;
use App\Services\Retrieval\HybridRetriever;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RetrievalTest extends TestCase
{
    use RefreshDatabase;

    private function article(string $slug, string $title, string $body, string $status = 'published'): KbArticle
    {
        $article = KbArticle::create([
            'slug' => $slug,
            'locale' => 'ar',
            'title' => $title,
            'summary' => mb_substr($body, 0, 120),
            'body' => $body,
            'status' => $status,
            'published_at' => $status === 'published' ? now() : null,
        ]);

        app(KnowledgeIndexer::class)->index($article);

        return $article->refresh();
    }

    private function knowledgeBase(): void
    {
        $this->article('returns-policy', 'سياسة الاسترجاع والاستبدال', <<<'MD'
        ## المدة المسموح بها
        يحق للعميل استرجاع الجهاز خلال ١٤ يوماً من تاريخ الاستلام، بشرط أن يكون الجهاز بحالته الأصلية.

        ## الاستبدال
        الاستبدال متاح خلال ٣٠ يوماً في حال وجود عيب مصنعي، ويتم تحويل المبلغ على نفس وسيلة الدفع.
        MD);

        $this->article('delivery-times', 'مواعيد وشروط التوصيل', <<<'MD'
        ## القاهرة والجيزة
        التوصيل خلال ٤٨ ساعة من تأكيد الطلب في القاهرة والجيزة، ورسوم التوصيل ٧٥ جنيهاً.

        ## المحافظات
        التوصيل للمحافظات من ٣ إلى ٥ أيام عمل عن طريق شركة شحن، ومدة التوصيل لا تشمل يوم الجمعة.
        MD);

        $this->article('warranty', 'الضمان والصيانة', <<<'MD'
        ## مدة الضمان
        جميع الأجهزة بضمان سنة كاملة ضد عيوب الصناعة، والضمان لا يغطي الكسر أو سوء الاستخدام.

        ## الصيانة
        الصيانة في مركز الخدمة المعتمد خلال ٧ أيام عمل من تسجيل الطلب.
        MD);
    }

    public function test_it_finds_the_article_that_answers_an_arabic_question(): void
    {
        $this->knowledgeBase();

        $results = app(HybridRetriever::class)->search('ينفع أرجّع الجهاز بعد أسبوعين من الاستلام؟');

        $this->assertNotEmpty($results);
        $this->assertSame('returns-policy', $results[0]->chunk->article->slug);
    }

    public function test_it_survives_hamza_and_digit_spelling_differences(): void
    {
        $this->knowledgeBase();

        $results = app(HybridRetriever::class)->search('رسوم التوصيل فى القاهره كام');

        $this->assertSame('delivery-times', $results[0]->chunk->article->slug);
    }

    public function test_it_ignores_unpublished_articles(): void
    {
        $this->article('internal-draft', 'مسودة داخلية عن الاسترجاع', 'سياسة استرجاع داخلية غير منشورة للفريق فقط.', 'draft');

        $this->assertSame([], app(HybridRetriever::class)->search('سياسة استرجاع داخلية'));
    }

    public function test_indexing_is_idempotent(): void
    {
        $article = $this->article('warranty', 'الضمان والصيانة', "## مدة الضمان\nالضمان سنة كاملة على الأجهزة.");

        $before = $article->chunks()->count();
        app(KnowledgeIndexer::class)->index($article);

        $this->assertSame($before, $article->refresh()->chunks()->count());
        $this->assertSame($before, $article->chunk_count);
        $this->assertNotNull($article->indexed_at);
    }

    public function test_the_evaluation_harness_scores_the_retriever(): void
    {
        $this->knowledgeBase();

        $report = app(RetrievalEvaluator::class)->evaluate([
            ['id' => 'q1', 'question' => 'كام يوم استرجاع الجهاز؟', 'expected' => 'returns-policy'],
            ['id' => 'q2', 'question' => 'التوصيل للمحافظات بياخد قد إيه؟', 'expected' => 'delivery-times'],
            ['id' => 'q3', 'question' => 'الضمان بيغطي الكسر؟', 'expected' => 'warranty'],
        ]);

        $this->assertSame(1.0, $report['recall_at_k']);
        $this->assertSame(1.0, $report['mrr']);
        $this->assertCount(3, $report['rows']);
        $this->assertTrue($report['rows'][0]['recall']);
    }
}
