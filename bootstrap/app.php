<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\FormatApiResponse;
use App\Support\ApiPayload;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        apiPrefix: 'api/v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'active.user' => EnsureUserIsActive::class,
            'permission' => PermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (): bool => true);
        $exceptions->respond(function (Response $response, Throwable $error, Request $request): Response {
            $route = $request->route();

            return $route instanceof Route && in_array(FormatApiResponse::class, $route->gatherMiddleware(), true)
                ? ApiPayload::format($response)
                : $response;
        });
    })->create();
