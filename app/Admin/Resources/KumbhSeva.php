<?php

namespace App\Admin\Resources;

class KumbhSeva extends ServiceResource
{
    public string $title = 'Kumbh Seva';

    public string $singular = 'Kumbh Seva';

    public string $group = 'Ardh Kumbh 2028';

    public string $icon = 'waves';

    protected function type(): string
    {
        return 'kumbh';
    }
}
