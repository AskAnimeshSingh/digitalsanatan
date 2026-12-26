<?php

namespace App\Models;

use App\Models\Concerns\FlushesPageCache;
use App\Services\MediaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** A video, photo or blog sent in by a user. Files stay on the private disk until an admin approves them. */
class CommunityPost extends BaseModel
{
    use FlushesPageCache;

    public const STATUSES = ['pending' => 'Waiting for review', 'approved' => 'Approved (live)', 'rejected' => 'Rejected'];

    public const TYPES = ['image' => 'Photo', 'video' => 'Video', 'blog' => 'Blog'];

    protected $attributes = ['status' => 'pending'];

    protected $casts = ['approved_at' => 'datetime'];

    protected static function booted(): void
    {
        static::deleted(function (self $post) {
            if ($post->path) {
                Storage::disk('local')->delete($post->path);
                app(MediaService::class)->delete($post->path);
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved')->with('user')->latest('approved_at')->latest('id');
    }

    /** Moves the file to the public disk when approved and back to the private one when not. */
    public function syncVisibility(): void
    {
        $live = $this->status === 'approved';
        $private = Storage::disk('local');
        $public = Storage::disk('public');

        if (! $this->path) {
            $this->forceFill(['approved_at' => $live ? ($this->approved_at ?? now()) : null])->save();

            return;
        }

        if ($live && $private->exists($this->path)) {
            $from = $this->path;
            if ($this->type !== 'video') {
                // Re-encoding also strips location and camera data from the photo.
                $to = app(MediaService::class)->image(new UploadedFile($private->path($from), basename($from), null, null, true), 'community');
            } else {
                $to = $from;
                $public->writeStream($to, $private->readStream($from));
            }
            $private->delete($from);
            $this->forceFill(['path' => $to, 'approved_at' => now()])->save();
        } elseif (! $live && $public->exists($this->path)) {
            $private->writeStream($this->path, $public->readStream($this->path));
            app(MediaService::class)->delete($this->path);
            $this->forceFill(['approved_at' => null])->save();
        }
    }
}
