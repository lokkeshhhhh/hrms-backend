<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Api\ApiController;
use App\Services\Hr\AdminKnowledgeBaseService;
use Illuminate\Http\Request;

final class AdminKnowledgeBaseController extends ApiController
{
    public function __construct(private readonly AdminKnowledgeBaseService $service) {}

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

    public function fetchCategory(Request $request)
    {
        return $this->respond($this->service->fetchCategory($request));
    }

    public function approve(Request $request)
    {
        return $this->respond($this->service->approve($request));
    }

    public function reject(Request $request)
    {
        return $this->respond($this->service->reject($request));
    }

    public function markStar(Request $request)
    {
        return $this->respond($this->service->markStar($request));
    }
}
