<?php

namespace App\Http\Controllers;

use App\Models\Darshan;
use Illuminate\Http\Request;

/** Live Daily Darshan for signed in devotees who opted in. Never page cached. */
class DarshanController extends Controller
{
    public function show(Request $request)
    {
        return view('site.darshan.live', [
            'optedIn' => (bool) $request->user()->darshan_opted_in_at,
            'today' => Darshan::published()->with('temple')->orderByDesc('date')->orderByDesc('id')->first(),
        ]);
    }

    public function update(Request $request)
    {
        $join = $request->boolean('join');
        $request->user()->forceFill(['darshan_opted_in_at' => $join ? now() : null])->save();

        return redirect()->route('darshan.live')->with('status', $join ? 'Daily Darshan is on for your account.' : 'Daily Darshan is turned off.');
    }
}
