<?php

namespace App\Http\Controllers\Api\Recruitment;

use App\Http\Controllers\Api\ApiController;
use App\Services\Recruitment\PublicRecruitmentService;
use Illuminate\Http\Request;

final class PublicRecruitmentController extends ApiController
{
    public function __construct(private readonly PublicRecruitmentService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function storeResponse(Request $request)
    {
        return $this->respond($this->service->storeResponse($request));
    }
}
