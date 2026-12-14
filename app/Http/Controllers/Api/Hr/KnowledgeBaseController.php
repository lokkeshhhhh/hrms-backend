<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Api\ApiController;
use App\Services\Hr\KnowledgeBaseService;
use Illuminate\Http\Request;

final class KnowledgeBaseController extends ApiController
{
    public function __construct(private readonly KnowledgeBaseService $service) {}

    /**
     * Lists knowledge base entries for the module overview.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads article categories for a new knowledge base entry.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Submits an employee knowledge base entry.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads the employee's entry and the available department and category choices for editing.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Saves changes to the selected knowledge base entry.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Returns details for the selected knowledge base entry.
     */
    public function view($id)
    {
        return $this->respond($this->service->view($id));
    }

    /**
     * Returns details for the selected knowledge base entry.
     */
    public function show()
    {
        return $this->respond($this->service->show());
    }

    /**
     * Marks a knowledge base entry as outdated.
     */
    public function outdate(Request $request)
    {
        return $this->respond($this->service->outdate($request));
    }
}
