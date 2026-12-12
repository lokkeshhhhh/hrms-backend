<?php

namespace App\Services\Hr;

use App\Models\Department;
use App\Models\JobVacancy;
use App\Models\Skill;
use App\Support\ApiPagination;
use Illuminate\Pagination\LengthAwarePaginator;

class DepartmentService
{
    public function index(ApiPagination $page): LengthAwarePaginator
    {
        return Department::forListing()->paginate($page->perPage, page: $page->page);
    }

    public function store(array $data): Department
    {
        return Department::create($data);
    }

    public function show(Department $department): Department
    {
        return $department->load(['subDepartments', 'designations']);
    }

    public function update(Department $department, array $data): Department
    {
        $department->update($data);

        return $department;
    }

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
