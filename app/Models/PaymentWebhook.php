<?php

namespace App\Models;

class PaymentWebhook extends BaseModel
{
    protected $casts = ['payload' => 'array', 'processed_at' => 'datetime'];
}
