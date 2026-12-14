<?php

namespace App\Http\Controllers\Api\Recruitment;

use App\Http\Controllers\Api\ApiController;
use App\Services\Recruitment\PublicRecruitmentService;
use Illuminate\Http\Request;

final class PublicRecruitmentController extends ApiController
{
    public function __construct(private readonly PublicRecruitmentService $service) {}

    /**
     * Lists public job listings for the module overview.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Validates the vacancy and applicant eligibility before storing a public application.
     */
    public function storeResponse(Request $request)
    {
        return $this->respond($this->service->storeResponse($request));
    }
}
