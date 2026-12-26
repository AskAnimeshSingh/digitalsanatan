<?php

namespace App\Services\I18n;

/**
 * Translates the visible text of a finished page. Markup is left byte for byte as it was:
 * scripts, styles, textareas, form values and anything marked translate="no" are never touched.
 */
class HtmlTranslator
{
    private const TOKENS = '~(<!--.*?-->|<(script|style|textarea)\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>.*?</\2>|<(\w+)\b[^>]*\stranslate="no"[^>]*>.*?</\3>|<[a-zA-Z/!](?:[^>"\']|"[^"]*"|\'[^\']*\')*>)~si';

    private const ATTRIBUTES = '~(\s(?:placeholder|title|aria-label|alt|data-confirm|data-done)=")([^"]*)(")~';

    public function __construct(private Dictionary $dictionary) {}

    public function translate(string $html): string
    {
        // preg_split returns each tag followed by its captured tag names; those extras are dropped here.
        preg_match_all(self::TOKENS, $html, $matches, PREG_OFFSET_CAPTURE);
        $out = '';
        $offset = 0;
        $option = null;

        foreach ($matches[0] as [$tag, $at]) {
            $text = substr($html, $offset, $at - $offset);
            if ($option !== null && trim($text) !== '') {
                // An option without a value submits its text, so keep the original as the value.
                $translated = $this->text($text);
                if ($translated !== $text) {
                    $out = substr_replace($out, ' value="'.trim($text).'">', $option, 1);
                }
                $out .= $translated;
            } else {
                $out .= $this->text($text);
            }
            $option = null;

            if (preg_match('~^<(script|style|textarea|!)~i', $tag) || str_contains($tag, ' translate="no"')) {
                $out .= $tag;
            } else {
                $out .= preg_replace_callback(self::ATTRIBUTES, fn ($m) => $m[1].$this->text($m[2]).$m[3], $tag);
                if (preg_match('~^<option\b~i', $tag) && ! preg_match('~\svalue=~i', $tag)) {
                    $option = strlen($out) - 1;
                }
            }
            $offset = $at + strlen($tag);
        }

        return $out.$this->text(substr($html, $offset));
    }

    /** One run of text, still HTML escaped. Unknown text is returned unchanged. */
    private function text(string $raw): string
    {
        if (trim($raw) === '') {
            return $raw;
        }
        $lines = preg_split('~(\r?\n)~', $raw, -1, PREG_SPLIT_DELIM_CAPTURE);
        foreach ($lines as $i => $line) {
            if ($i % 2 || trim($line) === '') {
                continue;
            }
            preg_match('~^(\s*)(.*?)(\s*)$~su', $line, $m);
            $plain = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $found = $this->dictionary->lookup($plain);
            if ($found !== null) {
                $lines[$i] = $m[1].e($found).$m[3];
            }
        }

        return implode('', $lines);
    }
}
