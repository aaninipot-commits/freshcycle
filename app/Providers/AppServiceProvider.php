<?php

namespace App\Providers;

use App\Models\AppNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Older WAMP MySQL/MariaDB versions limit index keys; this keeps the email index short enough.
        Schema::defaultStringLength(191);

        View::composer('layouts.app', function ($view) {
            $user = Auth::user();
            if ($user) {
                $view->with([
                    'bellItems' => AppNotification::where('user_id', $user->id)->latest()->limit(4)->get(),
                    'bellUnread' => AppNotification::where('user_id', $user->id)->whereNull('read_at')->count(),
                ]);
            }
        });
    }
}
