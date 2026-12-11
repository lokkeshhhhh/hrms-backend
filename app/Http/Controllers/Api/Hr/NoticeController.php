<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Api\ApiController;
use App\Services\Hr\NoticeService;
use Illuminate\Http\Request;

final class NoticeController extends ApiController
{
    public function __construct(private readonly NoticeService $service) {}

    public function index(?string $type = null)
    {
        return $this->respond($this->service->index($type));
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

    public function view()
    {
        return $this->respond($this->service->view());
    }

    public function toggleStatus(Request $request)
    {
        return $this->respond($this->service->toggleStatus($request));
    }

    public function sendNotice(Request $request)
    {
        return $this->respond($this->service->sendNotice($request));
    }

    public function republish(Request $request)
    {
        return $this->respond($this->service->republish($request));
    }

    public function changePinStatus(Request $request)
    {
        return $this->respond($this->service->changePinStatus($request));
    }

    public function toggleConsent(Request $request)
    {
        return $this->respond($this->service->toggleConsent($request));
    }

    public function getConsents($id)
    {
        return $this->respond($this->service->getConsents($id));
    }
}
