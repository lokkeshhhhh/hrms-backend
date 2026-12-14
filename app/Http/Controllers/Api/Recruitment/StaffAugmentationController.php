<?php

namespace App\Http\Controllers\Api\Recruitment;

use App\Http\Controllers\Api\ApiController;
use App\Services\Recruitment\StaffAugmentationService;
use Illuminate\Http\Request;

final class StaffAugmentationController extends ApiController
{
    public function __construct(private readonly StaffAugmentationService $service) {}

    /**
     * Lists staff augmentation profiles for the module overview.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads departments, designations, skills, industries, and phone codes for a new staff augmentation profile.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Creates a staff augmentation profile with its project and skill details.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Returns the staff profile with its project history and skills.
     */
    public function show($id)
    {
        return $this->respond($this->service->show($id));
    }

    /**
     * Loads the staff profile, existing skill and project records, and profile form options.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Updates the profile, project history, and skills.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Renders the staff profile with its project history and skills for printing.
     */
    public function print($id)
    {
        return $this->respond($this->service->print($id));
    }
}
