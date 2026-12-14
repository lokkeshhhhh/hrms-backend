<?php

namespace App\Http\Controllers\Api\Salaries;

use App\Http\Controllers\Api\ApiController;
use App\Services\Salaries\SalaryBifurcationMasterService;
use Illuminate\Http\Request;

final class SalaryBifurcationMasterController extends ApiController
{
    public function __construct(private readonly SalaryBifurcationMasterService $service) {}

    /**
     * Lists salary component templates for the module overview.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Returns an empty form payload for creating a salary component template.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Creates a salary component template from the submitted data.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads the salary component template for editing.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Saves changes to the selected salary component template.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Removes the selected salary component template.
     */
    public function destroy($id)
    {
        return $this->respond($this->service->destroy($id));
    }

    /**
     * Returns details for the selected salary component template.
     */
    public function show(int $id)
    {
        return $this->respond($this->service->show($id));
    }
}
