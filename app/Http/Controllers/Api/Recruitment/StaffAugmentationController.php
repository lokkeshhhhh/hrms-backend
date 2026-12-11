<?php

namespace App\Http\Controllers\Api\Recruitment;

use App\Http\Controllers\Api\ApiController;
use App\Services\Recruitment\StaffAugmentationService;
use Illuminate\Http\Request;

final class StaffAugmentationController extends ApiController
{
    public function __construct(private readonly StaffAugmentationService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function create()
    {
        return $this->respond($this->service->create());
    }

    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    public function show($id)
    {
        return $this->respond($this->service->show($id));
    }

    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    public function print($id)
    {
        return $this->respond($this->service->print($id));
    }
}
