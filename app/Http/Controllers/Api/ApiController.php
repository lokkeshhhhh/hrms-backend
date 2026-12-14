<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ModuleDataResource;
use Illuminate\Contracts\Support\Responsable;
use Symfony\Component\HttpFoundation\Response;

abstract class ApiController extends Controller
{
    /**
     * Passes through prepared responses, returns no content for null, and wraps other module data in the standard resource.
     */
    protected function respond(mixed $data): Response|Responsable
    {
        return match (true) {
            $data instanceof Response, $data instanceof Responsable => $data,
            $data === null => response()->noContent(),
            default => ModuleDataResource::make($data),
        };
    }
}
