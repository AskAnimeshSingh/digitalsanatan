<?php

namespace App\Models;

class FamilyMember extends BaseModel
{
    protected $casts = ['dob' => 'date'];
}
