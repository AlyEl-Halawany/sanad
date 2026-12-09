<?php

namespace Tests\Unit;

use App\Services\Knowledge\ArabicNormalizer;
use PHPUnit\Framework\TestCase;

class ArabicNormalizerTest extends TestCase
{
    private ArabicNormalizer $normalizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->normalizer = new ArabicNormalizer;
    }

    public function test_it_folds_alef_and_hamza_forms(): void
    {
        $this->assertSame('احمد ابراهيم', $this->normalizer->normalize('أحمد إبراهيم'));
        $this->assertSame('استرجاع', $this->normalizer->normalize('إسترجاع'));
    }

    public function test_it_strips_diacritics_and_tatweel(): void
    {
        $this->assertSame('محمد', $this->normalizer->normalize('مُحَمَّـــد'));
    }

    public function test_it_folds_teh_marbuta_and_alef_maksura(): void
    {
        // Both spellings of the same word have to land on one search key.
        $this->assertSame(
            $this->normalizer->normalize('فاتورة'),
            $this->normalizer->normalize('فاتوره'),
        );
        $this->assertStringStartsWith('فاتور', $this->normalizer->normalize('فاتورة'));
        $this->assertStringStartsWith('مصطف', $this->normalizer->normalize('مصطفى'));
    }

    public function test_it_converts_arabic_indic_digits(): void
    {
        $normalized = $this->normalizer->normalize('٢٥٠٠٠ جنيه');

        $this->assertStringStartsWith('25000 ', $normalized);
        $this->assertStringNotContainsString('٢', $normalized);
    }

    public function test_it_removes_punctuation_and_collapses_space(): void
    {
        $this->assertSame('مواعيد توصيل', $this->normalizer->normalize('مواعيد   التوصيل؟!'));
    }

    public function test_it_stems_the_definite_article_and_suffixes(): void
    {
        $this->assertSame('استرجاع', $this->normalizer->stem('الاسترجاع'));
        $this->assertSame('ضمان', $this->normalizer->stem('ضمانها'));
        $this->assertSame('فواتير', $this->normalizer->stem('فواتيره'));
    }

    public function test_it_drops_stopwords_from_tokens(): void
    {
        $tokens = $this->normalizer->tokens('الشحنة بتوصل في القاهرة في كام يوم؟');

        $this->assertNotContains('في', $tokens);
        $this->assertNotEmpty(array_filter($tokens, fn (string $token) => str_starts_with($token, 'قاهر')));
    }
}
