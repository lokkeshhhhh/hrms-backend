<?php

namespace App\Http\Controllers\Api\Project;

use App\Http\Controllers\Api\ApiController;
use App\Services\Project\POAService;
use Illuminate\Http\Request;

final class POAController extends ApiController
{
    public function __construct(private readonly POAService $service) {}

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

    public function destroy($id)
    {
        return $this->respond($this->service->destroy($id));
    }

    public function weeklyIndex()
    {
        return $this->respond($this->service->weeklyIndex());
    }

    public function weeklyCreate()
    {
        return $this->respond($this->service->weeklyCreate());
    }

    public function weeklyStore(Request $request)
    {
        return $this->respond($this->service->weeklyStore($request));
    }

    public function weeklyEdit($id)
    {
        return $this->respond($this->service->weeklyEdit($id));
    }

    public function weeklyUpdate(Request $request, $id)
    {
        return $this->respond($this->service->weeklyUpdate($request, $id));
    }

    public function weeklyView($id)
    {
        return $this->respond($this->service->weeklyView($id));
    }

    public function weeklyDestroy($id)
    {
        return $this->respond($this->service->weeklyDestroy($id));
    }

    public function fetchMembers(Request $request)
    {
        return $this->respond($this->service->fetchMembers($request));
    }

    public function mailReport(Request $request)
    {
        return $this->respond($this->service->mailReport($request));
    }

    public function addToAgenda(Request $request)
    {
        return $this->respond($this->service->addToAgenda($request));
    }
}
