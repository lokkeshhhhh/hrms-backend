<?php

namespace App\Services\Hr;

use App\Models\Department;
use App\Models\JobVacancy;
use App\Models\Skill;
use App\Support\ApiPagination;
use Illuminate\Pagination\LengthAwarePaginator;

class DepartmentService
{
    /**
     * Pages departments for administration.
     */
    public function index(ApiPagination $page): LengthAwarePaginator
    {
        return Department::forListing()->paginate($page->perPage, page: $page->page);
    }

    /**
     * Creates a department from the submitted data.
     */
    public function store(array $data): Department
    {
        return Department::create($data);
    }

    /**
     * Returns the department together with its sub-departments and designations.
     */
    public function show(Department $department): Department
    {
        return $department->load(['subDepartments', 'designations']);
    }

    /**
     * Saves changes to the selected department.
     */
    public function update(Department $department, array $data): Department
    {
        $department->update($data);

        return $department;
    }

    /**
     * Returns department options for recruitment forms.
     */
    public function recruitmentOptions(Department $department, string $resource, ApiPagination $page): LengthAwarePaginator
    {
        $query = match ($resource) {
            'skills' => Skill::where('department', $department->id)->where('status', 1)->orderBy('name')->select('id', 'name'),
            'vacancies' => JobVacancy::whereNull('closed_on')->withWhereHas('Job', fn ($query) => $query
                ->where('department_id', $department->id)->select('id', 'title', 'designation_id'))->select('id', 'job_id'),
            'designations' => $department->designations()->active()->forListing(),
            'sub-departments' => $department->subDepartments()->active()->forListing(),
        };

        return $query->orderBy('id')->paginate($page->perPage, page: $page->page);
    }
}
