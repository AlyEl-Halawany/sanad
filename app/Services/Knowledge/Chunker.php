<?php

namespace App\Services\Knowledge;

/**
 * Splits a knowledge base article into retrieval units. Splits on markdown
 * headings and paragraph boundaries, keeps sentences whole, and overlaps one
 * sentence so a fact that straddles a boundary stays retrievable.
 */
class Chunker
{
    public function __construct(private readonly ArabicNormalizer $normalizer)
    {
    }

    /**
     * @return list<array{position:int, content:string, content_normalized:string, token_count:int, checksum:string}>
     */
    public function chunk(string $body, int $targetWords = 140, int $maxWords = 220): array
    {
        $blocks = $this->blocks($body);
        $chunks = [];
        $buffer = [];
        $bufferWords = 0;

        foreach ($blocks as $block) {
            $blockWords = $this->wordCount($block);

            if ($bufferWords > 0 && $bufferWords + $blockWords > $maxWords) {
                $chunks[] = $this->flush($buffer);
                $overlap = $this->overlap($buffer);
                $buffer = $overlap === '' ? [] : [$overlap];
                $bufferWords = $overlap === '' ? 0 : $this->wordCount($overlap);
            }

            $buffer[] = $block;
            $bufferWords += $blockWords;

            if ($bufferWords >= $targetWords) {
                $chunks[] = $this->flush($buffer);
                $overlap = $this->overlap($buffer);
                $buffer = $overlap === '' ? [] : [$overlap];
                $bufferWords = $overlap === '' ? 0 : $this->wordCount($overlap);
            }
        }

        if ($buffer !== [] && $this->wordCount(implode(' ', $buffer)) > 0) {
            $chunks[] = $this->flush($buffer);
        }

        $position = 0;
        $out = [];

        foreach ($chunks as $content) {
            $content = trim($content);
            if ($content === '') {
                continue;
            }

            $normalized = $this->normalizer->normalize($content);
            $out[] = [
                'position' => $position++,
                'content' => $content,
                'content_normalized' => $normalized,
                'token_count' => $this->wordCount($content),
                'checksum' => hash('sha256', $normalized),
            ];
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    private function blocks(string $body): array
    {
        $blocks = [];
        $lines = preg_split('/\R/u', $body) ?: [];
        $paragraph = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);

            if ($trimmed === '') {
                if ($paragraph !== []) {
                    $blocks[] = implode(' ', $paragraph);
                    $paragraph = [];
                }

                continue;
            }

            if (str_starts_with($trimmed, '#')) {
                if ($paragraph !== []) {
                    $blocks[] = implode(' ', $paragraph);
                    $paragraph = [];
                }
                $blocks[] = trim(ltrim($trimmed, '#'));

                continue;
            }

            $paragraph[] = $trimmed;
        }

        if ($paragraph !== []) {
            $blocks[] = implode(' ', $paragraph);
        }

        // Break very long paragraphs on sentence boundaries.
        $expanded = [];
        foreach ($blocks as $block) {
            if ($this->wordCount($block) <= 90) {
                $expanded[] = $block;

                continue;
            }

            $sentences = $this->sentences($block);
            $current = [];
            foreach ($sentences as $sentence) {
                $current[] = $sentence;
                if ($this->wordCount(implode(' ', $current)) >= 70) {
                    $expanded[] = implode(' ', $current);
                    $current = [];
                }
            }
            if ($current !== []) {
                $expanded[] = implode(' ', $current);
            }
        }

        return $expanded;
    }

    /**
     * @return list<string>
     */
    private function sentences(string $text): array
    {
        $parts = preg_split('/(?<=[.!?؟\x{06D4}])\s+/u', $text) ?: [];

        return array_values(array_filter(array_map('trim', $parts), fn (string $s) => $s !== ''));
    }

    /**
     * @param  list<string>  $buffer
     */
    private function overlap(array $buffer): string
    {
        if ($buffer === []) {
            return '';
        }

        $sentences = $this->sentences((string) end($buffer));

        return $sentences === [] ? '' : (string) end($sentences);
    }

    /**
     * @param  list<string>  $buffer
     */
    private function flush(array $buffer): string
    {
        return implode("\n\n", $buffer);
    }

    private function wordCount(string $text): int
    {
        $words = preg_split('/\s+/u', trim($text)) ?: [];

        return count(array_filter($words, fn (string $w) => $w !== ''));
    }
}
