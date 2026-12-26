<?php

namespace App\Services\I18n;

use App\Models\Translation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/** Known translations: lang/{locale}.json, overridden by the rows kept in the database. */
class Dictionary
{
    private const NUMBER = '~\d+(?:,\d+)*(?:\.\d+)?~';

    private const DATE_WORDS = [
        'Jan' => 'जन', 'Feb' => 'फ़र', 'Mar' => 'मार्च', 'Apr' => 'अप्रैल', 'May' => 'मई', 'Jun' => 'जून', 'Jul' => 'जुलाई', 'Aug' => 'अग', 'Sep' => 'सित', 'Oct' => 'अक्टू', 'Nov' => 'नव', 'Dec' => 'दिस',
        'January' => 'जनवरी', 'February' => 'फ़रवरी', 'March' => 'मार्च', 'April' => 'अप्रैल', 'June' => 'जून', 'July' => 'जुलाई', 'August' => 'अगस्त', 'September' => 'सितंबर', 'October' => 'अक्टूबर', 'November' => 'नवंबर', 'December' => 'दिसंबर',
        'Mon' => 'सोम', 'Tue' => 'मंगल', 'Wed' => 'बुध', 'Thu' => 'गुरु', 'Fri' => 'शुक्र', 'Sat' => 'शनि', 'Sun' => 'रवि', 'AM' => 'पूर्वाह्न', 'PM' => 'अपराह्न',
    ];

    /** @var array<string, array<string, string>> */
    private array $loaded = [];

    /** Text seen with no translation, collected only when switched on. @var array<string, true>|null */
    public ?array $missing = null;

    public static function normalise(string $text): string
    {
        return trim(preg_replace('~\s+~u', ' ', $text));
    }

    public function forget(): void
    {
        $this->loaded = [];
        Cache::forget('i18n.en');
        Cache::forget('i18n.hi');
    }

    /** @return array<string, string> */
    public function all(string $locale): array
    {
        return $this->loaded[$locale] ??= Cache::rememberForever('i18n.'.$locale, function () use ($locale) {
            $file = lang_path($locale.'.json');
            $lines = is_file($file) ? (array) json_decode(file_get_contents($file), true) : [];
            foreach (Translation::where('locale', $locale)->whereNotNull('value')->where('value', '!=', '')->get(['source', 'value']) as $row) {
                $lines[$row->source] = $row->value;
            }

            return $lines;
        });
    }

    public function lookup(string $text): ?string
    {
        $locale = app()->getLocale();
        $text = self::normalise($text);
        // English pages only ever need to translate what an admin typed in Hindi.
        $foreign = $locale === 'hi' ? preg_match('~[A-Za-z]~', $text) : preg_match('~\p{Devanagari}~u', $text);
        if (! $foreign) {
            return null;
        }

        $found = $this->find($text, $this->all($locale), $locale);
        if ($found === null && $this->missing !== null) {
            $this->missing[$text] = true;
        }

        return $found;
    }

    private function find(string $text, array $lines, string $locale): ?string
    {
        if (isset($lines[$text])) {
            return $lines[$text];
        }
        // Arrows, bullets and trailing colons around a known phrase.
        if (preg_match('~^([^\p{L}\p{N}₹(]*)(.*?)(\s*[:→←*|·/—-]*)$~u', $text, $m) && ($m[1] !== '' || $m[3] !== '') && isset($lines[$m[2]])) {
            return $m[1].$lines[$m[2]].$m[3];
        }
        // "Only 5 seat(s) left" is stored as "Only {n} seat(s) left".
        if (preg_match_all(self::NUMBER, $text, $numbers)) {
            $pattern = preg_replace(self::NUMBER, '{n}', $text);
            if (isset($lines[$pattern])) {
                $i = 0;

                return preg_replace_callback('~\{n\}~', function () use ($numbers, &$i) {
                    return $numbers[0][$i++] ?? '';
                }, $lines[$pattern]);
            }
        }
        // Lists such as "Haridwar, Uttarakhand" or "Page title | Site name", when every part is known.
        foreach ([' | ', ' · ', ', '] as $separator) {
            if (str_contains($text, $separator)) {
                $parts = explode($separator, $text);
                $done = array_map(fn ($p) => $this->find($p, $lines, $locale) ?? (preg_match('~[A-Za-z]~', $p) ? null : $p), $parts);
                if (! in_array(null, $done, true)) {
                    return implode($separator, $done);
                }
            }
        }
        if ($locale === 'hi') {
            $date = preg_replace_callback('~\b[A-Za-z]+\b~', fn ($m) => self::DATE_WORDS[$m[0]] ?? $m[0], $text);
            if ($date !== $text && ! preg_match('~[A-Za-z]~', $date)) {
                return $date;
            }
        }
        // Excerpts cut short with "..." are matched to the full text they came from.
        if (str_ends_with($text, '...') && mb_strlen($text) > 40) {
            $start = rtrim(mb_substr($text, 0, -3));
            foreach ($lines as $source => $value) {
                if (str_starts_with((string) $source, $start)) {
                    return Str::limit($value, mb_strlen($start));
                }
            }
        }

        return null;
    }
}
