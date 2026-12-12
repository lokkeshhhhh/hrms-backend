<?php

namespace App\Actions;

use App\Models\CareerHistory;
use App\Models\Department;
use App\Models\Designation;
use App\Models\SubDepartment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

final class DeleteOrganizationRecord
{
    public function __invoke(Model $record): void
    {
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

        try {
            $record->delete();
        } catch (QueryException $error) {
            if ($error->getCode() !== '23503') {
                throw $error;
            }

            abort(409, 'This organization record is still in use.');
        }
    }
}
