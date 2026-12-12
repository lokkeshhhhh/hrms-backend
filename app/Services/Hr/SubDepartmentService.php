<?php

namespace App\Services\Hr;

use App\Models\Department;
use App\Models\SubDepartment;
use App\Support\ApiPagination;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class SubDepartmentService
{
    public function index(ApiPagination $page, ?int $departmentId = null): LengthAwarePaginator
    {
        return SubDepartment::with('department:id,name')
            ->when($departmentId, fn ($query) => $query->where('department_id', $departmentId))
            ->forListing()->paginate($page->perPage, page: $page->page);
    }

    public function create(): array
    {
        return ['departments' => Department::active()->forListing()->get(['id', 'name'])];
    }

    public function store(array $data): SubDepartment
    {
        return SubDepartment::create($data);
    }

    public function update(SubDepartment $subDepartment, array $data): SubDepartment
    {
        $subDepartment->fill($data);
        if ($subDepartment->isDirty('department_id') && $subDepartment->employees()->withTrashed()->exists()) {
            throw ValidationException::withMessages(['department_id' => 'Move employees out of this sub-department before changing its department.']);
        }

        $subDepartment->save();

        return $subDepartment;
    }
}
