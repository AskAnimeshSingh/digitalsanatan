<?php

namespace App\Models;

use App\Models\Concerns\FlushesPageCache;

class Announcement extends BaseModel
{
    use FlushesPageCache;

    public const TYPES = ['general' => 'General', 'puja' => 'New Puja', 'chadhava' => 'New Chadhava', 'festival' => 'Festival', 'kumbh' => 'Ardh Kumbh', 'donation' => 'Donation Campaign', 'seva' => 'Special Seva', 'maintenance' => 'Maintenance', 'emergency' => 'Emergency'];

    protected $casts = ['publish_at' => 'datetime', 'expires_at' => 'datetime', 'is_published' => 'boolean', 'is_pinned' => 'boolean', 'show_in_topbar' => 'boolean'];

    public function scopeLive($q)
    {
        return $q->where('is_published', true)
            ->where(fn ($w) => $w->whereNull('publish_at')->orWhere('publish_at', '<=', now()))
            ->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function scopeFor($q, ?User $user)
    {
        $audiences = ['all'];
        if ($user) {
            $audiences[] = 'users';
            if (Donation::where('user_id', $user->id)->where('status', 'paid')->exists()) {
                $audiences[] = 'donors';
            }
            if (Booking::where('user_id', $user->id)->where('status', '!=', 'pending_payment')->exists()) {
                $audiences[] = 'devotees';
            }
        }

        return $q->whereIn('audience', $audiences)->orderByDesc('is_pinned')->orderByDesc('priority')->latest();
    }
}
