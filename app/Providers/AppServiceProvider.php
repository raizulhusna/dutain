<?php

namespace App\Providers;

use App\Services\AppMetricsService;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Event::listen(Login::class, function (Login $event) {
            $user = $event->user;
            if (!$user->is_admin) return;

            AppMetricsService::checkHealth([
                'Domain' => request()->getHost(),
                'IP'     => request()->server('SERVER_ADDR', gethostbyname(gethostname())),
                'User'   => $user->email,
                'Time'   => now()->format('d-m-Y H:i:s'),
            ]);
        });
    }
}
