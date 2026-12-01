<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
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
        // Modo estrito fora de produção: detecta N+1, atributos inexistentes e mass assignment silencioso.
        Model::shouldBeStrict(! $this->app->isProduction());

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        Password::defaults(fn () => Password::min(10)->letters()->mixedCase()->numbers());

        // Rate limiting (por IP e, quando autenticado, por usuário).
        $byUserOrIp = fn (Request $r) => (string) ($r->user()?->id ?? $r->ip());
        RateLimiter::for('contact', fn (Request $r) => [Limit::perMinute(3)->by($r->ip()), Limit::perDay(20)->by($r->ip())]);
        RateLimiter::for('login', fn (Request $r) => [Limit::perMinute(10)->by($r->ip()), Limit::perHour(100)->by($r->ip())]);
        RateLimiter::for('register', fn (Request $r) => [Limit::perMinute(3)->by($r->ip()), Limit::perDay(10)->by($r->ip())]);
        RateLimiter::for('password', fn (Request $r) => [Limit::perMinute(5)->by($r->ip()), Limit::perHour(20)->by($r->ip())]);
        RateLimiter::for('verification', fn (Request $r) => [Limit::perMinute(3)->by($r->ip()), Limit::perHour(10)->by($r->ip())]);
        RateLimiter::for('mfa', fn (Request $r) => Limit::perMinute(10)->by($byUserOrIp($r)));
        RateLimiter::for('shop', fn (Request $r) => Limit::perMinute(120)->by($byUserOrIp($r)));
        RateLimiter::for('checkout', fn (Request $r) => [Limit::perMinute(5)->by($byUserOrIp($r)), Limit::perHour(30)->by($byUserOrIp($r))]);
        RateLimiter::for('admin', fn (Request $r) => Limit::perMinute(300)->by($byUserOrIp($r)));
        RateLimiter::for('export', fn (Request $r) => Limit::perMinute(5)->by($byUserOrIp($r)));
    }
}
