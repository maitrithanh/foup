<?php

use App\Http\Middleware\EnsureActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        // Trang lỗi không đi qua middleware giải mã, nên cookie ngôn ngữ để nguyên chữ.
        $middleware->encryptCookies(except: ['locale']);
        $middleware->web(append: [
            AuthenticateSession::class,
            EnsureActive::class,
            SetLocale::class,
            HandleInertiaRequests::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('mcp') || $request->expectsJson(),
        );
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            if ($request->is('mcp')) {
                return $response;
            }
            SetLocale::apply($request);
            $status = $response->getStatusCode();
            if ($status === 419) {
                return back()->withErrors(['session' => __('Phiên làm việc đã hết hạn, hãy thử lại.')]);
            }
            if (in_array($status, [403, 404, 429]) || (in_array($status, [500, 503]) && ! config('app.debug'))) {
                return Inertia::render('Error', ['status' => $status])->toResponse($request)->setStatusCode($status);
            }

            return $response;
        });
    })->create();
