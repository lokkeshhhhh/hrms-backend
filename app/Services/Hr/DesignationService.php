<?php

namespace App\Services\Hr;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Dropdown;
use App\Support\ApiPagination;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class DesignationService
{
    public function index(ApiPagination $page, ?int $departmentId = null): LengthAwarePaginator
    {
        return Designation::with(['order:id,value', 'department:id,name', 'subDepartment:id,name'])
            ->when($departmentId, fn ($query) => $query->where('department_id', $departmentId))
            ->orderByDesc('status')->orderByDesc('department_id')->orderBy('level')
            ->forListing()->paginate($page->perPage, page: $page->page);
    }

    public function create(): array
    {
        return [
            'departments' => Department::active()->forListing()->get(['id', 'name']),
            'orders' => Dropdown::where('key', 'designation_order')->where('status', 1)->orderBy('id')->get(['id', 'value']),
        ];
    }

    public function store(array $data): Designation
    {
        return Designation::create($data)->load(['order:id,value', 'department:id,name', 'subDepartment:id,name']);
    }

    public function update(Designation $designation, array $data): Designation
    {
        $designation->fill($data);
        if ($designation->isDirty(['department_id', 'sub_department_id'])) {
            $assignments = $designation->employees()->withTrashed();
            if ((clone $assignments)->where('department_id', '!=', $designation->department_id)->exists()) {
                throw ValidationException::withMessages(['department_id' => 'This designation is assigned to employees in a different department.']);
            }
            if ($designation->sub_department_id !== null && $assignments->where('sub_department_id', '!=', $designation->sub_department_id)->exists()) {
                throw ValidationException::withMessages(['sub_department_id' => 'This designation is assigned to employees in a different sub-department.']);
            }
        }

        $designation->save();

        return $designation->load(['order:id,value', 'department:id,name', 'subDepartment:id,name']);
    }
}
