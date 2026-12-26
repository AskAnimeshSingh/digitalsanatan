<?php

namespace App\Admin\Resources;

class Chadhava extends ServiceResource
{
    public string $title = 'Chadhava';

    public string $singular = 'Offering';

    public string $icon = 'flower-2';

    protected function type(): string
    {
        return 'chadhava';
    }
}
