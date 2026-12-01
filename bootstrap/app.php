<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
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
        $middleware->web(append: [
            SecurityHeaders::class,
            HandleInertiaRequests::class,
        ]);
        // A Hostinger usa proxy/CDN (hcdn) à frente da aplicação.
        $middleware->trustProxies(at: '*');
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('admin.index'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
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
            if (! app()->hasDebugModeEnabled() && in_array($status, [403, 404, 419, 429, 500, 503], true)) {
                if ($status === 419) {
                    return back()->with('error', 'A sessão expirou. Tente novamente.');
                }

                return Inertia::render('Error', ['status' => $status, 'meta' => ['title' => 'ECLIPSE', 'description' => '']])
                    ->withViewData(['meta' => ['title' => 'ECLIPSE', 'description' => ''], 'noindex' => true])
                    ->toResponse($request)
                    ->setStatusCode($status);
            }

            return $response;
        });
    })->create();
