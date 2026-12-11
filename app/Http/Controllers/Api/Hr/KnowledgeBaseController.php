<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Api\ApiController;
use App\Services\Hr\KnowledgeBaseService;
use Illuminate\Http\Request;

final class KnowledgeBaseController extends ApiController
{
    public function __construct(private readonly KnowledgeBaseService $service) {}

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

    public function view($id)
    {
        return $this->respond($this->service->view($id));
    }

    public function show()
    {
        return $this->respond($this->service->show());
    }

    public function outdate(Request $request)
    {
        return $this->respond($this->service->outdate($request));
    }
}
