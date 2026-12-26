<?php

namespace App\Admin;

use App\Admin\Field as F;

class SeoFields
{
    /** @return F[] */
    public static function all(): array
    {
        return [
            F::text('title', 'SEO title'), F::textarea('description', 'Meta description')->rules('max:500'),
            F::text('keywords', 'Focus and secondary keywords'), F::url('canonical', 'Canonical URL'),
            F::select('robots', 'Meta robots')->options(['index,follow' => 'Index, follow', 'noindex,follow' => 'No index, follow', 'noindex,nofollow' => 'No index, no follow']),
            F::text('og_title', 'Social title'), F::textarea('og_description', 'Social description')->rules('max:500'),
            F::url('og_image', 'Social image URL'),
            F::textarea('schema_json', 'Extra structured data (JSON-LD)')->rules('json'),
        ];
    }
}
