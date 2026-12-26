<?php

namespace App\Models;

class Setting extends BaseModel
{
    public $incrementing = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    protected $guarded = [];
}
