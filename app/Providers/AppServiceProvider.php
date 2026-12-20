<?php

namespace App\Providers;

use App\Models\KaihPeriod;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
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
        View::composer('layouts.app', function ($view) {
            $activeKaihPeriod = null;
            if (auth()->check() && Schema::hasTable('kaih_periods')) {
                $activeKaihPeriod = KaihPeriod::with('academicYear')
                    ->where('is_active', true)
                    ->orderByDesc('start_date')
                    ->first();
            }

            $view->with('activeKaihPeriod', $activeKaihPeriod);
        });
    }
}
