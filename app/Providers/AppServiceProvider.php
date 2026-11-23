<?php

namespace App\Providers;

use App\Services\ActivityLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Password::defaults(fn () => Password::min(10)->letters()->numbers());

        $log = fn (string $action, $subject = null, array $details = []) => app(ActivityLogger::class)->log($action, $subject, $details);

        Event::listen(fn (Login $e) => $log('auth.login', $e->user));
        Event::listen(fn (Logout $e) => $log('auth.logout', $e->user));
        Event::listen(fn (Failed $e) => $log('auth.failed', null, ['email' => $e->credentials['email'] ?? null]));
        Event::listen(fn (Lockout $e) => $log('auth.lockout', null, ['email' => $e->request->input('email')]));
    }
}
