<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Api\ApiController;
use App\Services\Hr\TicketCategoryService;
use Illuminate\Http\Request;

final class TicketCategoryController extends ApiController
{
    public function __construct(private readonly TicketCategoryService $service) {}

    /**
     * Lists ticket categories for the module overview.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads departments and users for a new ticket category.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Creates a ticket category and configures its department and permission associations.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads the category and the departments and users available for assignment.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Updates the category and its associated departments.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Changes the status of the selected ticket category.
     */
    public function toggleStatus(Request $request)
    {
        return $this->respond($this->service->toggleStatus($request));
    }
}
