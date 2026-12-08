<?php

namespace App\Providers;

use App\Models\AppNotification;
use App\Models\Semester;
use App\Support\Navigation;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(\App\Services\GradeService::class);
        $this->app->singleton(\App\Services\StudentInsightService::class);
    }

    public function boot(): void
    {
        // Aman untuk MySQL/MariaDB versi lama di hosting bersama (utf8mb4).
        Schema::defaultStringLength(191);

        Carbon::setLocale(config('app.locale', 'id'));

        Paginator::defaultView('partials.pagination');
        Paginator::defaultSimpleView('partials.pagination');

        if (config('app.force_https')) {
            URL::forceScheme('https');
        }

        // Data bersama untuk kerangka aplikasi (sidebar, topbar, notifikasi).
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            $user?->loadMissing(['student.classroom', 'teacher.homeroomClassroom']);

            $view->with([
                'authUser' => $user,
                'navGroups' => $user ? Navigation::for($user) : [],
                'unreadCount' => $user ? AppNotification::where('user_id', $user->id)->whereNull('read_at')->count() : 0,
                'latestNotifications' => $user
                    ? AppNotification::where('user_id', $user->id)->latest()->limit(6)->get()
                    : collect(),
                'activeSemester' => Semester::current(),
            ]);
        });
    }
}
