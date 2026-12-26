<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class Html
{
    /** Strips scripts, event handlers and unsafe URLs from editor content. */
    public static function clean(?string $html): ?string
    {
        if (blank($html)) {
            return null;
        }
        $config = (new HtmlSanitizerConfig)->allowSafeElements()->allowRelativeLinks()->allowRelativeMedias()->withMaxInputLength(200000);

        return (new HtmlSanitizer($config))->sanitize($html);
    }
}
