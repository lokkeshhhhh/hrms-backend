<?php

use App\Http\Middleware\ApiPublicIdentifiers;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\FormatApiResponse;
use App\Support\ApiPayload;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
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
        $middleware->api(append: [ApiPublicIdentifiers::class]);
        $middleware->prependToPriorityList(SubstituteBindings::class, ApiPublicIdentifiers::class);
        $middleware->alias([
            'active.user' => EnsureUserIsActive::class,
            'permission' => PermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (): bool => true);
        $exceptions->respond(function (Response $response, Throwable $error, Request $request): Response {
            $route = $request->route();
            if ($request->is('api/v1/leave*', 'api/v1/manager/leaves') && $error instanceof QueryException) {
                $status = match ($error->errorInfo[0] ?? null) {
                    '23P01', '23503', '23505' => 409,
                    '23514', '22003' => 422,
                    default => null,
                };
                if ($status) {
                    return ApiPayload::send(message: $status === 409
                        ? 'The change conflicts with an existing leave record or history.'
                        : 'The change violates leave policy or balance constraints.', code: $status);
                }
            }

            if ($request->is('api/*')) {
                if ($response->getStatusCode() >= 500) {
                    $response = response()->json(['message' => 'The operation could not be completed.'], $response->getStatusCode());
                } elseif ($error instanceof ModelNotFoundException) {
                    $response = response()->json(['message' => 'Record not found.'], 404);
                }
            }

            return $route instanceof Route && in_array(FormatApiResponse::class, $route->gatherMiddleware(), true)
                ? ApiPayload::format($response)
                : $response;
        });
    })->create();
