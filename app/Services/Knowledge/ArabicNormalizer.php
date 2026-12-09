<?php

namespace App\Services\Knowledge;

/**
 * Normalises Arabic (and mixed Arabic/Latin) text so that search and embeddings
 * are not defeated by the orthographic variation that is normal in real
 * customer mail: hamza forms, teh marbuta, diacritics, tatweel and Arabic-Indic
 * digits.
 */
class ArabicNormalizer
{
    /** Diacritics (tashkeel) plus the superscript alef and Quranic marks. */
    private const DIACRITICS = '/[\x{0610}-\x{061A}\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06DC}\x{06DF}-\x{06E4}\x{06E7}\x{06E8}\x{06EA}-\x{06ED}]/u';

    private const TATWEEL = '/\x{0640}/u';

    /** Alef with any hamza form, alef wasla and the bare alef all become alef. */
    private const ALEF_FORMS = '/[\x{0622}\x{0623}\x{0625}\x{0671}]/u';

    private const LETTER_FORMS = [
        "\u{0649}" => "\u{064A}", // alef maksura -> yeh
        "\u{0626}" => "\u{064A}", // yeh with hamza -> yeh
        "\u{0624}" => "\u{0648}", // waw with hamza -> waw
        "\u{0629}" => "\u{0647}", // teh marbuta -> heh
        "\u{06CC}" => "\u{064A}", // farsi yeh -> yeh
        "\u{06A9}" => "\u{0643}", // keheh -> kaf
    ];

    private const ARABIC_INDIC = [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
    ];

    /** High-frequency Arabic words that carry no retrieval signal. */
    public const STOPWORDS = [
        'من', 'في', 'على', 'عن', 'الي', 'الى', 'هو', 'هي', 'هم', 'انا', 'انت', 'نحن',
        'كان', 'كانت', 'يكون', 'مع', 'او', 'و', 'ثم', 'لكن', 'اذا', 'كل', 'بعض',
        'ما', 'لا', 'لم', 'لن', 'قد', 'هذا', 'هذه', 'ذلك', 'تلك', 'التي', 'الذي',
        'هل', 'كيف', 'متي', 'اين', 'لماذا', 'وقد', 'ولا', 'بعد', 'قبل', 'حتي',
        'the', 'a', 'an', 'of', 'to', 'in', 'on', 'for', 'and', 'or', 'is', 'are',
        'was', 'were', 'be', 'been', 'it', 'this', 'that', 'with', 'as', 'at', 'by',
        'i', 'we', 'you', 'my', 'our', 'your', 'do', 'does', 'did', 'can', 'could',
        'how', 'what', 'when', 'where', 'why', 'if', 'not', 'from',
    ];

    public function normalize(string $text): string
    {
        $text = $this->stripDiacritics($text);
        $text = strtr($text, self::LETTER_FORMS);
        $text = (string) preg_replace(self::ALEF_FORMS, "\u{0627}", $text);
        $text = strtr($text, self::ARABIC_INDIC);
        $text = mb_strtolower($text, 'UTF-8');
        $text = (string) preg_replace('/[\x{200C}-\x{200F}\x{202A}-\x{202E}]/u', '', $text);
        $text = (string) preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text);
        $text = (string) preg_replace('/\s+/u', ' ', $text);
        $text = trim($text);

        if ($text === '') {
            return '';
        }

        $stems = array_map(fn (string $token) => $this->stem($token), explode(' ', $text));

        return implode(' ', $stems);
    }

    /**
     * A deliberately light Arabic stemmer. It strips the definite article and
     * the possessive/plural suffixes that make the same word unrecognisable
     * between a question ("أرجّعها") and the article that answers it
     * ("الاسترجاع"). It is not a full morphological analyser and does not try
     * to be one.
     */
    public function stem(string $token): string
    {
        if (mb_strlen($token) <= 3 || preg_match('/^[0-9]+$/u', $token) === 1) {
            return $token;
        }

        $prefixes = ['وال', 'بال', 'كال', 'فال', 'لل', 'ال'];
        foreach ($prefixes as $prefix) {
            if (str_starts_with($token, $prefix) && mb_strlen($token) - mb_strlen($prefix) >= 3) {
                $token = mb_substr($token, mb_strlen($prefix));

                break;
            }
        }

        $suffixes = ['ها', 'هم', 'هن', 'كم', 'كن', 'نا', 'ات', 'ون', 'ين', 'ان', 'ية', 'ي', 'ك', 'ه'];
        foreach ($suffixes as $suffix) {
            if (str_ends_with($token, $suffix) && mb_strlen($token) - mb_strlen($suffix) >= 3) {
                $token = mb_substr($token, 0, mb_strlen($token) - mb_strlen($suffix));

                break;
            }
        }

        return $token;
    }

    public function stripDiacritics(string $text): string
    {
        $text = (string) preg_replace(self::DIACRITICS, '', $text);

        return (string) preg_replace(self::TATWEEL, '', $text);
    }

    /**
     * @return list<string>
     */
    public function tokens(string $text, bool $dropStopwords = true): array
    {
        $normalized = $this->normalize($text);
        if ($normalized === '') {
            return [];
        }

        $tokens = preg_split('/\s+/u', $normalized) ?: [];
        $tokens = array_values(array_filter($tokens, fn (string $token) => $token !== '' && mb_strlen($token) > 1));

        if ($dropStopwords) {
            $tokens = array_values(array_filter($tokens, fn (string $token) => ! in_array($token, self::STOPWORDS, true)));
        }

        return $tokens;
    }
}
