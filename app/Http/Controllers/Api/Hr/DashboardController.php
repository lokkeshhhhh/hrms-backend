<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Resources\ModuleDataResource;
use App\Services\Hr\DashboardService;
use Illuminate\Http\Request;

final class DashboardController
{
    public function __invoke(Request $request, DashboardService $dashboard): ModuleDataResource
    {
        return ModuleDataResource::make($dashboard->forUser($request->user(), $request->ip()));
    }
}
