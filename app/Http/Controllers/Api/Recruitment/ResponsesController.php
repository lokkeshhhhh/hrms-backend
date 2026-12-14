<?php

namespace App\Http\Controllers\Api\Recruitment;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\ResponseRequest;
use App\Services\Recruitment\ResponsesService;
use Illuminate\Http\Request;

final class ResponsesController extends ApiController
{
    public function __construct(private readonly ResponsesService $service) {}

    /**
     * Prepares employee, skill, source, status, and interview filters for the applicant list.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Returns the filtered applicant rows used by the recruitment table.
     */
    public function getResponses(Request $request)
    {
        return $this->respond($this->service->getResponses($request));
    }

    /**
     * Loads departments, application sources, response statuses, and employment types for a new applicant response.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Creates an applicant record using the submitted response details.
     */
    public function store(ResponseRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads the applicant response and the recruitment field options used to update it.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Updates the applicant's response and recruitment details.
     */
    public function update(ResponseRequest $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Loads applicant details with technical skills, interpersonal skills, and assessment levels.
     */
    public function view($id)
    {
        return $this->respond($this->service->view($id));
    }

    /**
     * Builds an offer letter using the applicant and submitted joining terms.
     */
    public function createOfferLetter(Request $request)
    {
        return $this->respond($this->service->createOfferLetter($request));
    }

    /**
     * Builds the recruitment response listing from the submitted filters.
     */
    public function filter(Request $request)
    {
        return $this->respond($this->service->filter($request));
    }

    /**
     * Loads applicant response information for the selected vacancy.
     */
    public function vacancyResponse($id)
    {
        return $this->respond($this->service->vacancyResponse($id));
    }
}
