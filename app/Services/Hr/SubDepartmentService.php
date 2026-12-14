<?php

namespace App\Services\Hr;

use App\Models\SubDepartment;
use App\Support\ApiPagination;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class SubDepartmentService
{
    /**
     * Pages sub-departments for administration.
     */
    public function index(ApiPagination $page, ?int $departmentId = null): LengthAwarePaginator
    {
        return SubDepartment::with('department:id,name')
            ->when($departmentId, fn ($query) => $query->where('department_id', $departmentId))
            ->forListing()->paginate($page->perPage, page: $page->page);
    }

    /**
     * Creates a sub-department from the submitted data.
     */
    public function store(array $data): SubDepartment
    {
        return SubDepartment::create($data);
    }

    /**
     * Saves changes to the selected sub-department.
     */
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
