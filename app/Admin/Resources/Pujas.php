<?php

namespace App\Admin\Resources;

class Pujas extends ServiceResource
{
    public string $title = 'Pujas';

    public string $singular = 'Puja';

    public string $icon = 'flame';

    protected function type(): string
    {
        return 'puja';
    }
}
