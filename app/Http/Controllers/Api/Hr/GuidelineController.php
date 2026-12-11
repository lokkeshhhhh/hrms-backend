<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Resources\ModuleDataResource;
use App\Services\Hr\GuidelineService;
use Illuminate\Http\Request;

final class GuidelineController
{
    public function __construct(private readonly GuidelineService $guidelines) {}

    public function index(Request $request): ModuleDataResource
    {
        return ModuleDataResource::make($this->guidelines->index($request->user()));
    }

    public function show(Request $request, string $slug): ModuleDataResource
    {
        return ModuleDataResource::make($this->guidelines->show($request->user(), $slug));
    }
}
