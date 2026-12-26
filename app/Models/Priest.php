<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Priest extends BaseModel
{
    use SoftDeletes;

    public function temple()
    {
        return $this->belongsTo(Temple::class);
    }
}
