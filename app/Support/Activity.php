<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

class Activity
{
    public static function log(string $action, string $description, ?Model $subject = null, ?array $changes = null): void
    {
        ActivityLog::create([
            'user_id' => auth()->id(), 'action' => $action, 'description' => mb_substr($description, 0, 250),
            'subject_type' => $subject ? $subject::class : null, 'subject_id' => $subject?->getKey(),
            'changes' => $changes, 'ip' => request()->ip(),
        ]);
    }
}
