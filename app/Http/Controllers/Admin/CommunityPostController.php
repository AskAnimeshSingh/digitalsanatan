<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommunityPost;
use Illuminate\Support\Facades\Storage;

class CommunityPostController extends Controller
{
    /** Lets a reviewer see a file that is not public yet. */
    public function media(CommunityPost $post)
    {
        $disk = Storage::disk($post->status === 'approved' ? 'public' : 'local');
        abort_unless($post->path && $disk->exists($post->path), 404);

        return response()->file($disk->path($post->path));
    }
}
