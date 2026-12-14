<?php

namespace App\Http\Controllers\Api\Recruitment;

use App\Http\Controllers\Api\ApiController;
use App\Services\Recruitment\CareersService;
use Illuminate\Http\Request;

final class CareersController extends ApiController
{
    public function __construct(private readonly CareersService $service) {}

    /**
     * Lists active careers postings and their vacancies for the requested engagement type.
     */
    public function jobs($type, $count)
    {
        return $this->respond($this->service->jobs($type, $count));
    }

    /**
     * Returns an active public job posting and its vacancies by slug.
     */
    public function getJobBySlug($slug)
    {
        return $this->respond($this->service->getJobBySlug($slug));
    }

    /**
     * Lists active skills available on the careers application form.
     */
    public function skills()
    {
        return $this->respond($this->service->skills());
    }

    /**
     * Lists countries available to applicants on the careers application form.
     */
    public function countries()
    {
        return $this->respond($this->service->countries());
    }

    /**
     * Checks for recent applications before recording a careers submission.
     */
    public function responseStore(Request $request)
    {
        return $this->respond($this->service->responseStore($request));
    }
}
