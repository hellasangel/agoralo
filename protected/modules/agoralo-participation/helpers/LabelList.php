<?php

namespace humhub\modules\agoralo\participation\helpers;

/**
 * A list setting with one entry per line: "key | Greek label | English label".
 */
class LabelList
{
    /**
     * @return array<string, array{el: string, en: string}>
     */
    public static function parse(string $text): array
    {
        $items = [];
        foreach (preg_split('/\R/u', $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line));
            if (count($parts) !== 3 || !preg_match('/^[a-z0-9_]+$/', $parts[0]) || $parts[1] === '' || $parts[2] === '' || isset($items[$parts[0]])) {
                return [];
            }
            $items[$parts[0]] = ['el' => $parts[1], 'en' => $parts[2]];
        }

        return $items;
    }

    public static function isValid(string $text): bool
    {
        return trim($text) !== '' && self::parse($text) !== [];
    }

    /**
     * key => label in the given language (Greek for "el", English otherwise).
     *
     * @return array<string, string>
     */
    public static function options(string $text, string $language): array
    {
        $lang = str_starts_with($language, 'el') ? 'el' : 'en';
        return array_map(fn($item) => $item[$lang], self::parse($text));
    }
}
