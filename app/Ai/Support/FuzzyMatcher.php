<?php

namespace App\Ai\Support;

class FuzzyMatcher
{
    /**
     * Pemetaan singkatan umum fakultas UNTIRTA ke kata kunci nama resmi.
     *
     * @var array<string, string>
     */
    private const ALIASES = [
        'ft' => 'teknik',
        'fh' => 'hukum',
        'feb' => 'ekonomi',
        'fe' => 'ekonomi',
        'fisip' => 'ilmu sosial',
        'fkip' => 'keguruan',
        'faperta' => 'pertanian',
        'fkik' => 'kedokteran',
        'fk' => 'kedokteran',
        'pasca' => 'pascasarjana',
        'mbkm' => 'merdeka belajar',
    ];

    /**
     * Filter array item menggunakan pencocokan langsung (termasuk alias singkatan),
     * lalu fallback ke pencocokan fuzzy (levenshtein / similar_text) bila hasil kosong.
     *
     * @template T
     * @param  array<int, T>  $items
     * @param  callable(T): string  $textExtractor
     * @return array<int, T>
     */
    public static function filter(array $items, string $query, callable $textExtractor): array
    {
        $needle = self::normalize($query);
        if ($needle === '') {
            return $items;
        }

        $candidates = self::expandCandidates($needle);

        // 1. Exact substring match (dengan ekspansi singkatan fakultas)
        $exact = array_values(array_filter($items, static function ($item) use ($candidates, $textExtractor): bool {
            $hay = self::normalize((string) $textExtractor($item));
            foreach ($candidates as $cand) {
                if ($cand !== '' && str_contains($hay, $cand)) {
                    return true;
                }
            }
            return false;
        }));

        if ($exact !== []) {
            return $exact;
        }

        // 2. Fuzzy fallback per kata untuk menangani typo (mis. "infrmtika", "metalrgi")
        return array_values(array_filter($items, static function ($item) use ($needle, $textExtractor): bool {
            $hay = self::normalize((string) $textExtractor($item));
            return self::fuzzyContains($hay, $needle);
        }));
    }

    public static function matches(string $haystack, string $query): bool
    {
        $needle = self::normalize($query);
        if ($needle === '') {
            return true;
        }

        $hay = self::normalize($haystack);
        foreach (self::expandCandidates($needle) as $cand) {
            if ($cand !== '' && str_contains($hay, $cand)) {
                return true;
            }
        }

        return self::fuzzyContains($hay, $needle);
    }

    private static function normalize(string $text): string
    {
        $lower = mb_strtolower(trim($text), 'UTF-8');
        return trim(preg_replace('/\s+/u', ' ', $lower) ?? '');
    }

    /**
     * @return array<int, string>
     */
    private static function expandCandidates(string $needle): array
    {
        $candidates = [$needle];
        if (isset(self::ALIASES[$needle])) {
            $candidates[] = self::ALIASES[$needle];
        }

        $words = preg_split('/[\s\-\/]+/u', $needle, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        foreach ($words as $w) {
            if (isset(self::ALIASES[$w])) {
                $candidates[] = self::ALIASES[$w];
            }
        }

        return array_values(array_unique($candidates));
    }

    private static function fuzzyContains(string $haystack, string $needle): bool
    {
        if ($haystack === '' || $needle === '') {
            return false;
        }

        $needleWords = preg_split('/[\s\-\/.,()]+/u', $needle, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $hayWords = preg_split('/[\s\-\/.,()]+/u', $haystack, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($needleWords === [] || $hayWords === []) {
            return false;
        }

        foreach ($needleWords as $nw) {
            $len = strlen($nw);
            if ($len < 3) {
                if (!str_contains($haystack, $nw)) {
                    return false;
                }
                continue;
            }

            $matchedWord = false;
            $maxDist = $len >= 7 ? 2 : 1;

            foreach ($hayWords as $hw) {
                if (str_contains($hw, $nw) || str_contains($nw, $hw)) {
                    $matchedWord = true;
                    break;
                }
                if (strlen($hw) <= 255 && $len <= 255 && levenshtein($nw, $hw) <= $maxDist) {
                    $matchedWord = true;
                    break;
                }
                similar_text($nw, $hw, $pct);
                if ($pct >= 76.0) {
                    $matchedWord = true;
                    break;
                }
            }

            if (!$matchedWord) {
                return false;
            }
        }

        return true;
    }
}
