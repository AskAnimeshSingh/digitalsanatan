<?php

namespace App\Providers;

use App\Models\Announcement;
use App\Models\MenuItem;
use App\Models\Setting;
use App\Services\I18n\ContentTranslator;
use App\Services\I18n\Dictionary;
use App\Support\Settings;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Settings::class);
        $this->app->scoped(Dictionary::class);
    }

    public function boot(): void
    {
        // Super admin passes every permission check.
        Gate::before(fn ($user) => $user->hasRole('super-admin') ? true : null);

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Text saved anywhere in admin is queued for the other language.
        foreach ([...array_keys(ContentTranslator::FIELDS), Setting::class] as $model) {
            $model::saved(function ($record) {
                $translator = app(ContentTranslator::class);
                if ($translator->register($record) && $translator->configured()) {
                    dispatch(fn () => app(ContentTranslator::class)->translatePending(100))->afterResponse();
                }
            });
        }

        ResetPassword::createUrlUsing(fn ($user, string $token) => route('password.reset', $token).'?email='.urlencode($user->email));

        View::composer('components.layout', function ($view) {
            $view->with('menus', Cache::remember('layout.menus', 600, fn () => MenuItem::whereNull('parent_id')->where('is_active', true)
                ->with('children')->orderBy('sort_order')->get()->groupBy('location')));
            $view->with('topbar', Cache::remember('layout.topbar', 120, fn () => Announcement::live()->where('audience', 'all')
                ->where('show_in_topbar', true)->orderByDesc('priority')->latest()->first()));
        });
    }
}
