<?php

namespace App\Http\Controllers\Api\Recruitment;

use App\Http\Controllers\Api\ApiController;
use App\Services\Recruitment\ReferralService;
use Illuminate\Http\Request;

final class ReferralController extends ApiController
{
    public function __construct(private readonly ReferralService $service) {}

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

    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    public function delete($id)
    {
        return $this->respond($this->service->delete($id));
    }

    public function markPaid(Request $request)
    {
        return $this->respond($this->service->markPaid($request));
    }

    public function viewResume($resume)
    {
        return $this->respond($this->service->viewResume($resume));
    }
}
