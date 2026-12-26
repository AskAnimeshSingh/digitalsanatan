<?php

namespace App\Http\Controllers\Admin;

use App\Admin\SettingsSchema;
use App\Http\Controllers\Controller;
use App\Jobs\SendMessage;
use App\Services\MediaService;
use App\Support\Activity;
use App\Support\Settings;
use Illuminate\Http\Request;
use Throwable;

class SettingsController extends Controller
{
    public function edit(?string $tab = null)
    {
        $tab ??= 'general';
        $schema = SettingsSchema::all();
        abort_unless(isset($schema[$tab]), 404);

        return view('admin.settings', ['tabs' => $schema, 'tab' => $tab, 'fields' => $schema[$tab]['fields']]);
    }

    public function update(Request $request, string $tab, Settings $settings, MediaService $media)
    {
        $schema = SettingsSchema::all();
        abort_unless(isset($schema[$tab]), 404);
        $fields = $schema[$tab]['fields'];

        $rules = [];
        foreach ($fields as $key => $f) {
            $name = str_replace('.', '__', $key);
            $rules[$name] = match ($f[1]) {
                'image' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120',
                'audio' => 'nullable|file|mimes:mp3,wav,ogg|max:2048',
                'youtube' => ['nullable', 'string', 'max:500', fn ($attribute, $value, $fail) => embed_url($value) ?: $fail('Paste a YouTube video or live link.')],
                'email' => 'nullable|email',
                'color' => ['nullable', 'regex:/^#[0-9a-f]{6}$/i'],
                'url' => 'nullable|url:http,https|max:500',
                'number' => 'nullable|integer|min:0',
                default => 'nullable|string|max:5000',
            };
        }
        $request->validate($rules);

        $changed = [];
        foreach ($fields as $key => $f) {
            $name = str_replace('.', '__', $key);
            $type = $f[1];
            if ($type === 'image' || $type === 'audio') {
                if ($request->hasFile($name)) {
                    $media->delete($settings->get($key));
                    $file = $request->file($name);
                    $settings->set($key, $type === 'image' ? $media->image($file, 'brand') : $media->file($file, 'audio'));
                    $changed[] = $key;
                } elseif ($request->boolean('remove_'.$name)) {
                    $media->delete($settings->get($key));
                    $settings->set($key, null);
                    $changed[] = $key;
                }

                continue;
            }
            if ($type === 'secret') {
                // Blank means "keep the saved value"; secrets are never sent back to the browser.
                if ($request->boolean('clear_'.$name)) {
                    $settings->set($key, null, true);
                    $changed[] = $key;
                } elseif (filled($request->input($name))) {
                    $settings->set($key, trim($request->input($name)), true);
                    $changed[] = $key;
                }

                continue;
            }
            $value = $type === 'checkbox' ? ($request->boolean($name) ? '1' : '0') : $request->input($name);
            if ((string) $settings->get($key) !== (string) $value) {
                $settings->set($key, $value);
                $changed[] = $key;
            }
        }
        if ($changed) {
            Activity::log('settings', 'Changed settings: '.implode(', ', $changed));
        }

        return back()->with('status', 'Settings saved.');
    }

    public function test(Request $request)
    {
        $data = $request->validate(['channel' => 'required|in:email,sms,whatsapp', 'to' => 'required|string|max:190']);
        try {
            SendMessage::dispatchSync($data['channel'], $data['to'], $data['channel'] === 'email' ? 'test' : 'otp', 'Test message', $data['channel'] === 'email' ? 'This is a test message from '.site_name().'.' : '123456');
        } catch (Throwable $e) {
            return back()->withErrors(['to' => 'Sending failed: '.$e->getMessage()]);
        }

        return back()->with('status', 'Test message sent to '.$data['to']);
    }
}
