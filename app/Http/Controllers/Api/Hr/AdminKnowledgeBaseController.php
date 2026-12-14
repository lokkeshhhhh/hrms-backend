<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Api\ApiController;
use App\Services\Hr\AdminKnowledgeBaseService;
use Illuminate\Http\Request;

final class AdminKnowledgeBaseController extends ApiController
{
    public function __construct(private readonly AdminKnowledgeBaseService $service) {}

    /**
     * Lists knowledge base entries for the module overview.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads departments for a new knowledge base entry.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Creates a knowledge base entry from the administrative form.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads the article, departments, and categories for an administrative edit.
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
     * Lists available knowledge base categories.
     */
    public function fetchCategory(Request $request)
    {
        return $this->respond($this->service->fetchCategory($request));
    }

    /**
     * Records administrative approval of a knowledge base entry.
     */
    public function approve(Request $request)
    {
        return $this->respond($this->service->approve($request));
    }

    /**
     * Records administrative rejection of a knowledge base entry.
     */
    public function reject(Request $request)
    {
        return $this->respond($this->service->reject($request));
    }

    /**
     * Updates the featured status of a knowledge base entry.
     */
    public function markStar(Request $request)
    {
        return $this->respond($this->service->markStar($request));
    }
}
