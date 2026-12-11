<?php

namespace App\Http\Controllers\Api\Recruitment;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\ResponseRequest;
use App\Services\Recruitment\ResponsesService;
use Illuminate\Http\Request;

final class ResponsesController extends ApiController
{
    public function __construct(private readonly ResponsesService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function getResponses(Request $request)
    {
        return $this->respond($this->service->getResponses($request));
    }

    public function create()
    {
        return $this->respond($this->service->create());
    }

    public function store(ResponseRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    public function update(ResponseRequest $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    public function view($id)
    {
        return $this->respond($this->service->view($id));
    }

    public function createOfferLetter(Request $request)
    {
        return $this->respond($this->service->createOfferLetter($request));
    }

    public function filter(Request $request)
    {
        return $this->respond($this->service->filter($request));
    }

    public function vacancyResponse($id)
    {
        return $this->respond($this->service->vacancyResponse($id));
    }
}
