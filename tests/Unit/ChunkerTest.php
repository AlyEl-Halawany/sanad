<?php

namespace Tests\Unit;

use App\Services\Knowledge\ArabicNormalizer;
use App\Services\Knowledge\Chunker;
use PHPUnit\Framework\TestCase;

class ChunkerTest extends TestCase
{
    public function test_it_splits_on_headings_and_keeps_positions_sequential(): void
    {
        $chunker = new Chunker(new ArabicNormalizer);

        $body = "## المدة\nالاسترجاع متاح خلال ١٤ يوم من الاستلام.\n\n## الشروط\nالجهاز لازم يكون بحالته الأصلية بكامل ملحقاته.\n";
        $chunks = $chunker->chunk($body, 5, 12);

        $this->assertGreaterThanOrEqual(2, count($chunks));
        $this->assertSame(range(0, count($chunks) - 1), array_column($chunks, 'position'));
        $this->assertStringContainsString('الاسترجاع', $chunks[0]['content']);
    }

    public function test_every_chunk_carries_a_normalised_form_and_checksum(): void
    {
        $chunker = new Chunker(new ArabicNormalizer);

        $chunks = $chunker->chunk("## عنوان\nمحتوى المقال هنا.");

        $this->assertSame(hash('sha256', $chunks[0]['content_normalized']), $chunks[0]['checksum']);
        $this->assertGreaterThan(0, $chunks[0]['token_count']);
    }

    public function test_long_paragraphs_are_split_on_sentence_boundaries(): void
    {
        $chunker = new Chunker(new ArabicNormalizer);

        $sentence = 'هذه جملة طويلة نسبياً تشرح سياسة الشركة في التعامل مع الطلبات المتأخرة. ';
        $chunks = $chunker->chunk(str_repeat($sentence, 12), 40, 60);

        $this->assertGreaterThan(1, count($chunks));
        foreach ($chunks as $chunk) {
            $this->assertLessThanOrEqual(120, $chunk['token_count']);
        }
    }
}
