<?php

namespace App\Actions;

use App\Models\CareerHistory;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Headquarter;
use App\Models\SubDepartment;
use Illuminate\Support\Facades\DB;

final class DeleteOrganizationRecord
{
    public function __invoke(Department|SubDepartment|Designation|Headquarter $record): void
    {
        DB::transaction(function () use ($record): void {
            $record = $record->newQuery()->lockForUpdate()->findOrFail($record->getKey());

            // A soft delete updates the row, so foreign keys cannot enforce these checks.
            $assigned = match (true) {
                $record instanceof Department => $record->employees()->withTrashed()->exists()
                    || $record->subDepartments()->exists() || $record->designations()->exists(),
                $record instanceof SubDepartment => $record->employees()->withTrashed()->exists()
                    || $record->designations()->exists(),
                $record instanceof Designation => $record->employees()->withTrashed()->exists(),
                $record instanceof Headquarter => $record->priEmployee()->withTrashed()->exists()
                    || $record->secEmployee()->withTrashed()->exists(),
            };
            abort_if($assigned, 409, 'This organization record is still in use.');

            $careerColumn = match (true) {
                $record instanceof Department => 'department_id',
                $record instanceof SubDepartment => 'sub_department_id',
                $record instanceof Designation => 'designation_id',
                default => null,
            };
            if ($careerColumn !== null) {
                $hasHistory = CareerHistory::where($careerColumn, $record->getKey())
                    ->orWhere('previous_'.$careerColumn, $record->getKey())
                    ->exists();
                abort_if($hasHistory, 409, 'This organization record is referenced by career history.');
            }

            if ($record instanceof Headquarter) {
                $record->keyEmployee()->delete();
            }

            $record->delete();
        });
    }
}
