<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class Settings
{
    private ?array $items = null;

    private function all(): array
    {
        return $this->items ??= Cache::rememberForever('settings', fn () => Setting::all()
            ->mapWithKeys(fn ($s) => [$s->key => ['v' => $s->value, 's' => (bool) $s->is_secret]])->all());
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $row = $this->all()[$key] ?? null;
        if ($row === null || $row['v'] === null || $row['v'] === '') {
            return $default;
        }
        if (! $row['s']) {
            return $row['v'];
        }
        try {
            return Crypt::decryptString($row['v']);
        } catch (Throwable) {
            return $default;
        }
    }

    public function set(string $key, ?string $value, bool $secret = false): void
    {
        Setting::updateOrCreate(['key' => $key], [
            'value' => $secret && filled($value) ? Crypt::encryptString($value) : $value,
            'is_secret' => $secret,
        ]);
        $this->items = null;
        Cache::forget('settings');
        PageCache::flush();
    }
}
