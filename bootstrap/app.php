<?php

use App\Http\Middleware\BlockSuspiciousClients;
use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsureEligibleCustomer;
use App\Http\Middleware\EnsureStaff;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RequirePermission;
use App\Http\Middleware\RequireRecentPassword;
use App\Http\Middleware\SecurityHeaders;
use App\Support\SecurityMonitor;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(prepend: [BlockSuspiciousClients::class], append: [
            SecurityHeaders::class,
            EnsureAccountActive::class,
            HandleInertiaRequests::class,
        ]);
        $middleware->alias([
            'customer' => EnsureEligibleCustomer::class,
            'staff' => EnsureStaff::class,
            'permission' => RequirePermission::class,
            'reauth' => RequireRecentPassword::class,
        ]);
        // A Hostinger usa proxy/CDN (hcdn) à frente da aplicação.
        $middleware->trustProxies(at: '*');
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()?->isStaff() ? route('admin.index') : route('catalog.index'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['password', 'password_confirmation', 'current_password', 'confirm_password', 'code']);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || ($request->expectsJson() && ! $request->header('X-Inertia')),
        );

        // Violação de regra de negócio vira mensagem de validação, não erro 500.
        $exceptions->render(function (DomainException $e) {
            return back()->withErrors(['published' => $e->getMessage()]);
        });

        // Páginas de erro amigáveis (sem detalhes técnicos em produção).
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();
            // Acesso negado: registrado na auditoria e contabilizado para detecção de abuso.
            if ($status === 403) {
                SecurityMonitor::denied($request, $e->getMessage() ?: 'Acesso negado');
            }
            if (! app()->hasDebugModeEnabled() && in_array($status, [403, 404, 419, 429, 500, 503], true)) {
                if ($status === 419) {
                    return back()->with('error', 'A sessão expirou. Entre novamente.');
                }
                $meta = ['title' => 'ECLIPSE', 'description' => ''];

                return Inertia::render('Error', ['status' => $status, 'message' => $status === 403 ? $e->getMessage() : null, 'meta' => $meta])
                    ->withViewData(['meta' => $meta, 'noindex' => true])
                    ->toResponse($request)
                    ->setStatusCode($status);
            }

            return $response;
        });
    })->create();
