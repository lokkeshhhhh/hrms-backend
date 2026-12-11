<?php

namespace App\Http\Controllers\Api\Recruitment;

use App\Http\Controllers\Api\ApiController;
use App\Services\Recruitment\CareersService;
use Illuminate\Http\Request;

final class CareersController extends ApiController
{
    public function __construct(private readonly CareersService $service) {}

    public function jobs($type, $count)
    {
        return $this->respond($this->service->jobs($type, $count));
    }

    public function getJobBySlug($slug)
    {
        return $this->respond($this->service->getJobBySlug($slug));
    }

    public function skills()
    {
        return $this->respond($this->service->skills());
    }

    public function countries()
    {
        return $this->respond($this->service->countries());
    }

    public function responseStore(Request $request)
    {
        return $this->respond($this->service->responseStore($request));
    }
}
