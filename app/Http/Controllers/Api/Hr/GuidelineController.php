<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Resources\ModuleDataResource;
use App\Services\Hr\GuidelineService;
use Illuminate\Http\Request;

final class GuidelineController
{
    public function __construct(private readonly GuidelineService $guidelines) {}

    /**
     * Lists guidelines for the module overview.
     */
    public function index(Request $request): ModuleDataResource
    {
        return ModuleDataResource::make($this->guidelines->index($request->user()));
    }

    /**
     * Returns details for the selected guideline.
     */
    public function show(Request $request, string $slug): ModuleDataResource
    {
        return ModuleDataResource::make($this->guidelines->show($request->user(), $slug));
    }
}
