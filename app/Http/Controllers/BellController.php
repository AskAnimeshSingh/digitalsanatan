<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The header bell. Loaded by fetch so that pages stay cacheable.
 * Guests keep their read list in the browser; members keep it in the database.
 */
class BellController extends Controller
{
    public function state(Request $request)
    {
        $user = $request->user();
        $items = Announcement::live()->for($user)->limit(15)->get();
        $read = $user ? DB::table('announcement_reads')->where('user_id', $user->id)->pluck('announcement_id')->all() : [];

        return response()->json([
            'user' => $user ? ['name' => $user->name, 'staff' => $user->is_staff] : null,
            'unreadPersonal' => $user ? $user->unreadNotifications()->count() : 0,
            'items' => $items->map(fn ($a) => [
                'id' => $a->id, 'title' => $a->title, 'body' => str($a->body)->limit(90)->toString(), 'type' => Announcement::TYPES[$a->type] ?? '',
                'pinned' => $a->is_pinned, 'url' => route('announcements.show', $a->id), 'date' => ($a->publish_at ?? $a->created_at)->format('d M'),
                'read' => in_array($a->id, $read),
            ]),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function read(Request $request)
    {
        $data = $request->validate(['ids' => 'required|array|max:50', 'ids.*' => 'integer']);
        if ($user = $request->user()) {
            $ids = Announcement::whereIn('id', $data['ids'])->pluck('id');
            DB::table('announcement_reads')->insertOrIgnore($ids->map(fn ($id) => ['announcement_id' => $id, 'user_id' => $user->id])->all());
            $user->unreadNotifications()->update(['read_at' => now()]);
        }

        return response()->noContent();
    }

    public function index(Request $request)
    {
        return view('site.announcements.index', ['items' => Announcement::live()->for($request->user())->paginate(15)]);
    }

    public function show(Request $request, int $id)
    {
        $announcement = Announcement::live()->for($request->user())->whereKey($id)->firstOrFail();
        if ($user = $request->user()) {
            DB::table('announcement_reads')->insertOrIgnore(['announcement_id' => $id, 'user_id' => $user->id]);
        }

        return view('site.announcements.show', ['announcement' => $announcement]);
    }
}
