<?php

namespace App\Support;

/**
 * A deliberately small Markdown renderer for knowledge base bodies: headings,
 * paragraphs, bullet lists and inline emphasis. Articles are written by the
 * desk, not by the public, so this only has to cover what the editor produces.
 */
class Markdown
{
    public static function toHtml(string $markdown): string
    {
        $lines = preg_split('/\R/u', trim($markdown)) ?: [];
        $html = [];
        $inList = false;

        foreach ($lines as $line) {
            $trimmed = trim($line);

            if ($trimmed === '') {
                if ($inList) {
                    $html[] = '</ul>';
                    $inList = false;
                }

                continue;
            }

            if (preg_match('/^(#{1,4})\s+(.*)$/u', $trimmed, $matches) === 1) {
                if ($inList) {
                    $html[] = '</ul>';
                    $inList = false;
                }
                $level = min(4, max(2, strlen($matches[1])));
                $html[] = "<h{$level}>".self::inline($matches[2])."</h{$level}>";

                continue;
            }

            if (preg_match('/^[-*]\s+(.*)$/u', $trimmed, $matches) === 1) {
                if (! $inList) {
                    $html[] = '<ul>';
                    $inList = true;
                }
                $html[] = '<li>'.self::inline($matches[1]).'</li>';

                continue;
            }

            if ($inList) {
                $html[] = '</ul>';
                $inList = false;
            }

            $html[] = '<p>'.self::inline($trimmed).'</p>';
        }

        if ($inList) {
            $html[] = '</ul>';
        }

        return implode("\n", $html);
    }

    private static function inline(string $text): string
    {
        $escaped = e($text);
        $escaped = (string) preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $escaped);
        $escaped = (string) preg_replace('/(?<!\*)\*(?!\*)(.+?)(?<!\*)\*(?!\*)/u', '<em>$1</em>', $escaped);

        return $escaped;
    }
}
