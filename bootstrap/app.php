<?php

use App\Http\Middleware\ApiAuthMiddleware;
use App\Http\Middleware\CorsMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

// Preload Laravel session handlers before HandleExceptions converts PHP 8.6 create_sid() warnings into 500 errors.
@class_exists(\Illuminate\Session\ArraySessionHandler::class);
@class_exists(\Illuminate\Session\FileSessionHandler::class);
@class_exists(\Illuminate\Session\CookieSessionHandler::class);

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Behind a PaaS proxy (Render/Railway/etc.) so generated URLs use https.
        $middleware->trustProxies(at: '*');
        $middleware->prepend(CorsMiddleware::class);
        $middleware->alias([
            'apiauth' => ApiAuthMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api') || $request->is('api/*')) {
                return response()->json([
                    'status' => false,
                    'message' => 'Endpoint API tidak ditemukan.',
                    'errors' => new \stdClass(),
                ], 404);
            }

            return null;
        });
    })->create();
