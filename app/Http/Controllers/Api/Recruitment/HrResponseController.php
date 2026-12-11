<?php

namespace App\Http\Controllers\Api\Recruitment;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\HrResponseRequest;
use App\Services\Recruitment\HrResponseService;

final class HrResponseController extends ApiController
{
    public function __construct(private readonly HrResponseService $service) {}

    public function create($id)
    {
        return $this->respond($this->service->create($id));
    }

    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    public function store(HrResponseRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    public function update(HrResponseRequest $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }
}
