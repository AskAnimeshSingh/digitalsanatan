<?php

namespace App\Models;

class Favorite extends BaseModel
{
    public function favoritable()
    {
        return $this->morphTo();
    }
}
