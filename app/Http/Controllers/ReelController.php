<?php

namespace App\Http\Controllers;

use App\Models\CommunityPost;
use App\Models\GalleryItem;
use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Videos and blogs: public pages of approved work, and the signed in upload form. */
class ReelController extends Controller
{
    private const MAX_PENDING = 5;

    public function videos()
    {
        return view('site.reels.videos', [
            'posts' => CommunityPost::approved()->where('type', 'video')->paginate(12),
            'featured' => GalleryItem::where('is_active', true)->where('type', 'video')->orderBy('sort_order')->latest()->limit(12)->get(),
        ]);
    }

    public function blogs()
    {
        return view('site.reels.blogs', ['posts' => CommunityPost::approved()->where('type', 'blog')->paginate(12)]);
    }

    public function blog(int $id)
    {
        return view('site.reels.blog', ['post' => CommunityPost::approved()->where('type', 'blog')->findOrFail($id)]);
    }

    public function create(Request $request)
    {
        return view('site.reels.upload', ['mine' => CommunityPost::where('user_id', $request->user()->id)->latest('id')->limit(20)->get()]);
    }

    public function store(Request $request, Notifier $notifier)
    {
        $blog = $request->input('kind') === 'blog';
        $data = $request->validate([
            'title' => 'required|string|max:150', 'consent' => 'accepted',
            'caption' => 'nullable|string|max:500',
            'body' => $blog ? 'required|string|min:100|max:20000' : 'nullable',
            'cover' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:10240',
            'file' => $blog ? 'nullable' : 'required|file|mimetypes:image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime|max:102400',
        ], ['file.mimetypes' => 'Upload a JPG, PNG or WebP photo, or an MP4, WebM or MOV video.', 'file.max' => 'The file can be at most 100 MB.']);

        if (CommunityPost::where('user_id', $request->user()->id)->where('status', 'pending')->count() >= self::MAX_PENDING) {
            throw ValidationException::withMessages(['title' => 'You already have '.self::MAX_PENDING.' uploads waiting for review. Please wait for them to be checked.']);
        }

        $file = $request->file($blog ? 'cover' : 'file');
        $type = $blog ? 'blog' : (str_starts_with((string) $file->getMimeType(), 'video/') ? 'video' : 'image');
        if ($file && $type !== 'video') {
            $size = @getimagesize($file->getRealPath());
            if ($file->getSize() > 10 * 1024 * 1024 || ! $size || $size[0] * $size[1] > 40_000_000) {
                throw ValidationException::withMessages([$blog ? 'cover' : 'file' => 'Photos can be at most 10 MB and 40 megapixels.']);
            }
        }

        $post = CommunityPost::create([
            'user_id' => $request->user()->id, 'type' => $type, 'title' => $data['title'],
            'caption' => $blog ? null : ($data['caption'] ?? null), 'body' => $blog ? $data['body'] : null,
            'path' => $file?->store('community/'.now()->format('Y/m'), 'local'),
        ]);
        $notifier->send('admin_alert', ['message' => "New user upload waiting for review: {$post->title}"], setting('mail.admin_address'));

        return redirect()->route('reels.create')->with('status', 'Thank you. Your upload will appear on the website after it is approved.');
    }
}
