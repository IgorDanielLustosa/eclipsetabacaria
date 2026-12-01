<?php

namespace App\Providers;

use App\Http\Controllers\PageController;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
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
        // Segurança: detecta atributos não preenchíveis e consultas N+1 (lazy loading) fora de produção.
        Model::shouldBeStrict(! $this->app->isProduction());

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        Password::defaults(fn () => Password::min(10)->letters()->numbers());

        // Autorização por nível de acesso (verificada sempre no servidor).
        Gate::define('staff', fn (User $user) => $user->isStaff());
        Gate::define('admin', fn (User $user) => $user->isAdmin());

        // Rate limiting.
        RateLimiter::for('contact', fn (Request $request) => [
            Limit::perMinute(3)->by($request->ip()),
            Limit::perDay(20)->by($request->ip()),
        ]);
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('admin', fn (Request $request) => Limit::perMinute(120)->by((string) $request->user()?->id));

        // Invalida o catálogo público em cache quando produtos/categorias mudam.
        // Closure com retorno void: um listener que retorna false interrompe os demais (ex.: auditoria).
        $flush = function (): void {
            Cache::forget(PageController::CATALOG_CACHE_KEY);
        };
        foreach ([Product::class, Category::class] as $model) {
            $model::saved($flush);
            $model::deleted($flush);
        }
    }
}
