<?php

namespace App\Providers;

use App\Models\MrKolomTambahan;
use App\Models\MrRisiko;
use App\Observers\MrKolomTambahanObserver;
use App\Observers\MrRisikoObserver;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        \Illuminate\Support\Facades\Schema::defaultStringLength(191);
        MrRisiko::observe(MrRisikoObserver::class);
        MrKolomTambahan::observe(MrKolomTambahanObserver::class);
        \App\Models\MpnPengetahuan::observe(\App\Observers\MpnPengetahuanObserver::class);
        \App\Models\MpnPemanfaatan::observe(\App\Observers\MpnPemanfaatanObserver::class);
        \App\Models\MprAnalisisRisiko::observe(\App\Observers\MprAnalisisRisikoObserver::class);

        \Illuminate\Support\Facades\View::composer('components.layouts.app', function ($view) {
            $count = 0;
            if (auth()->check() && auth()->user()->isAdmin()) {
                $count = app(\App\Services\AdminTrashService::class)->totalCount();
            }
            $view->with('adminTrashCount', $count);
        });
    }
}
