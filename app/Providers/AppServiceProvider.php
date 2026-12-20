<?php

namespace App\Providers;

use App\Models\Announcement;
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
            $activeAnnouncements = collect();

            if (auth()->check()) {
                if (Schema::hasTable('kaih_periods')) {
                    $activeKaihPeriod = KaihPeriod::with('academicYear')
                        ->where('is_active', true)
                        ->orderByDesc('start_date')
                        ->first();
                }

                if (Schema::hasTable('announcements')) {
                    $user = auth()->user();
                    $activeAnnouncements = Announcement::where('is_active', true)
                        ->orderByDesc('created_at')
                        ->get()
                        ->filter(fn (Announcement $a) => $a->target_role === 'all' || $user->hasRole($a->target_role))
                        ->values();
                }
            }

            $view->with([
                'activeKaihPeriod'    => $activeKaihPeriod,
                'activeAnnouncements' => $activeAnnouncements,
            ]);
        });
    }
}
