<?php

namespace App\Services\Employee;

use App\Mail\SendCareerUpdate;
use App\Models\CareerHistory;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Dropdown;
use App\Models\Employee;
use App\Models\SalaryBifurcation;
use App\Models\SubDepartment;
use App\Services\SalaryCalculationService;
use App\Support\ApiPayload;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EmployeeCareerHistoryService
{
    public function index()
    {
        $userRole = auth()->user()->roles->first()->name;
        switch ($userRole) {
            case 'admin':
            case 'hr':
                $employeesCareer = CareerHistory::with(['employee:id,employee_id,fname,mname,lname', 'dropdown:id,value', 'department:id,name', 'designation:id,name', 'user:id,name'])->orderBy('employee_id')->orderBy('effective_date')->orderBy('id')->get()->groupBy('employee_id');

                return compact('employeesCareer');
            default:
                $employee = Employee::where('user_id', Auth::id())->first();
                $myCareer = CareerHistory::where('employee_id', $employee->id)->get();

                return compact('myCareer');
        }
    }

    public function store(Request $request)
    {
        DB::beginTransaction();
        try {
            $employee = Employee::where('id', $request->employee_id)->first();
            $role = auth()->user()->roles->first()->name;
            $request->validate(['employee_id' => 'required', 'dropdown_id' => 'required', 'effective_date' => 'required', 'employee_remark' => 'required|min:10|max:225', 'managment_remark' => 'required|min:10|max:225']);
            $careerHistory = new CareerHistory(['employee_id' => $request->employee_id, 'dropdown_id' => $request->dropdown_id, 'effective_date' => $request->effective_date, 'employee_remark' => $request->employee_remark, 'managment_remark' => $request->managment_remark]);
            $careerHistory->created_by = Auth::id();
            $careerHistory->previous_monthly_ctc = $employee->basic_salary;
            $careerHistory->previous_ctc = $employee->ctc;
            $careerHistory->previous_department_id = $employee->department_id;
            $careerHistory->previous_sub_department_id = $employee->sub_department_id;
            $careerHistory->previous_designation_id = $employee->designation_id;
            $careerHistory->has_previous_details = 1;
            $careerHistory->effective_date = $request->effective_date;
            // Fetch current designation, sub-department, and department names
            $oldDesignation = Designation::find($employee->designation_id);
            $oldSubDepartment = SubDepartment::find($employee->sub_department_id);
            $oldDepartment = Department::find($employee->department_id);
            if ($request->filled('ctc') || $request->filled('designation_id') && $request->filled('sub_department_id') && $request->filled('department_id')) {
                if ($request->filled('ctc')) {
                    $request->validate(['ctc' => 'numeric|min:0']);
                    $newEmployeeSalary = $request->ctc / 12;
                    $oldEmployeeSalary = $employee->basic_salary;
                    if ($newEmployeeSalary == $oldEmployeeSalary) {
                        return ApiPayload::result('error', 'New CTC should not be equal to old CTC');
                    } elseif ($newEmployeeSalary > $oldEmployeeSalary) {
                        $careerHistory->career_transition = 1;
                    } else {
                        $careerHistory->career_transition = 0;
                    }
                    $careerHistory->ctc = $request->ctc;
                    $careerHistory->monthly_ctc = $request->ctc / 12;
                    $employee->ctc = $request->ctc;
                    $employee->basic_salary = $request->ctc / 12;
                }
                if ($request->filled('department_id') || $request->filled('sub_department_id') || $request->filled('designation_id')) {
                    $request->validate(['department_id' => 'required_with:sub_department_id,designation_id', 'sub_department_id' => 'required_with:department_id,designation_id', 'designation_id' => 'required_with:sub_department_id,department_id']);
                    // Check if designation incresed or decresed
                    $newDesignation = Designation::where('id', $request->designation_id)->first();
                    $oldDesignation = Designation::where('id', $employee->designation_id)->first();
                    if ($newDesignation->level == $oldDesignation->level && $newDesignation->name == $oldDesignation->name) {
                        return ApiPayload::result('error', 'The designation entered is equal to the old designation. Please select a different designation.');
                    } elseif ($newDesignation->level > $oldDesignation->level) {
                        $careerHistory->career_transition = 1;
                    } else {
                        $careerHistory->career_transition = 0;
                    }
                    $careerHistory->department_id = $request->department_id;
                    $careerHistory->sub_department_id = $request->sub_department_id;
                    $careerHistory->designation_id = $request->designation_id;
                    $employee->designation_id = $request->designation_id;
                    $employee->department_id = $request->department_id;
                    $employee->sub_department_id = $request->sub_department_id;
                }
            } else {
                return ApiPayload::result('error', 'Enter CTC or department, sub-department and designation.');
            }
            if ($careerHistory->save()) {
                // Update employee details
                $employee->update();
                // Update salary bifurcation if monthly_ctc is given
                if ($careerHistory->monthly_ctc) {
                    $oldBifurcation = SalaryBifurcation::where('employee_id', $careerHistory->employee_id)->whereNull('valid_to')->first();
                    $masterId = $oldBifurcation ? $oldBifurcation->salary_bifurcation_master_id : null;
                    abort_if(! $masterId, 500, 'Salary bifurcation master not found. Please try again.');
                    (new SalaryCalculationService)->calculateAndCreate($careerHistory->employee_id, $careerHistory->ctc, $masterId, $careerHistory->effective_date);
                }
                DB::commit();

                return ApiPayload::result('success', 'Updated successfully');
            } else {
                DB::rollBack();

                return ApiPayload::result('error', 'Unable to update');
            }
        } catch (Throwable $th) {
            DB::rollBack();

            return ApiPayload::result('error', 'Unable to update: '.$th->getMessage());
        }
    }

    // Fetch designation by department
    public function fetchSubDepartmentAndDesignation(Request $request)
    {
        $subDepartments = SubDepartment::where('department_id', $request->id)->get();
        $designations = Designation::where('department_id', $request->id)->get();

        return response()->json(['sub_department' => $subDepartments, 'designations' => $designations], 200);
    }

    public function view($id)
    {
        $userRole = auth()->user()->roles->first()->name;
        $employeeCareer = CareerHistory::where('id', $id)->first();
        $departments = Department::all();
        $subDepartments = SubDepartment::where('department_id', $employeeCareer->department_id)->get();
        $designations = Designation::where('department_id', $employeeCareer->department_id)->get();
        $dropdowns = Dropdown::where('key', 'career_update_type')->get();

        return compact('employeeCareer', 'departments', 'dropdowns', 'userRole', 'subDepartments', 'designations');
    }

    public function edit(Request $request, $id)
    {
        $careerHistory = CareerHistory::where('id', $id)->first();
        $originalEffectiveDate = $careerHistory->effective_date;
        $employee = Employee::where('id', $careerHistory->employee_id)->first();
        $oldSalaryBifurcation = SalaryBifurcation::where('employee_id', $employee->id)->where('valid_to', Carbon::parse($careerHistory->effective_date)->subDay())->latest()->first();
        $role = auth()->user()->roles->first()->name;
        $request->validate(['dropdown_id' => 'required', 'effective_date' => 'required', 'employee_remark' => 'required|min:10|max:225', 'managment_remark' => 'required|min:10|max:225']);
        $careerHistory->dropdown_id = $request->dropdown_id;
        $careerHistory->effective_date = $request->effective_date;
        $careerHistory->employee_remark = $request->employee_remark;
        $careerHistory->managment_remark = $request->managment_remark;
        $careerHistory->created_by = Auth::id();
        if ($request->filled('ctc') || $request->filled('designation_id') && $request->filled('sub_department_id') && $request->filled('department_id')) {
            if ($request->filled('ctc')) {
                $request->validate(['ctc' => 'numeric|min:0']);
                $newEmployeeSalary = $request->ctc / 12;
                $oldEmployeeSalary = $careerHistory->monthly_ctc;
                if ($newEmployeeSalary == $oldEmployeeSalary) {
                    return ApiPayload::result('error', 'New CTC should not be equal to old CTC');
                } elseif ($newEmployeeSalary > $oldEmployeeSalary) {
                    $careerHistory->career_transition = 1;
                } else {
                    $careerHistory->career_transition = 0;
                }
                $careerHistory->ctc = $request->ctc;
                $careerHistory->monthly_ctc = $request->ctc / 12;
                $employee->ctc = $request->ctc;
                $employee->basic_salary = $request->ctc / 12;
            }
            if ($request->filled('department_id') || $request->filled('sub_department_id') || $request->filled('designation_id')) {
                $request->validate(['department_id' => 'required_with:sub_department_id,designation_id', 'sub_department_id' => 'required_with:department_id,designation_id', 'designation_id' => 'required_with:sub_department_id,department_id']);
                // Check if designation incresed or decresed
                $newDesignation = Designation::where('id', $request->designation_id)->first();
                $oldDesignation = Designation::where('id', $employee->designation_id)->first();
                if ($newDesignation->level == $oldDesignation->level && $newDesignation->name == $oldDesignation->name) {
                    return ApiPayload::result('error', 'The designation entered is equal to the old designation. Please select a different designation.');
                } elseif ($newDesignation->level > $oldDesignation->level) {
                    $careerHistory->career_transition = 1;
                } else {
                    $careerHistory->career_transition = 0;
                }
                $careerHistory->department_id = $request->department_id;
                $careerHistory->sub_department_id = $request->sub_department_id;
                $careerHistory->designation_id = $request->designation_id;
                $employee->designation_id = $request->designation_id;
                $employee->department_id = $request->department_id;
                $employee->sub_department_id = $request->sub_department_id;
            }
        } else {
            return ApiPayload::result('error', 'Enter CTC or department, sub-department and designation.');
        }
        if ($careerHistory->update()) {
            // Update employee details
            $employee->update();
            // Update salary bifurcation if monthly_ctc is given
            if ($careerHistory->monthly_ctc) {
                // Find the bifurcation that was created/associated with this career history record originally
                $bifurcation = SalaryBifurcation::where('employee_id', $employee->id)->where('valid_from', $originalEffectiveDate)->first();
                $masterId = null;
                if ($bifurcation) {
                    $masterId = $bifurcation->salary_bifurcation_master_id;
                } else {
                    $latestBif = SalaryBifurcation::where('employee_id', $employee->id)->latest()->first();
                    $masterId = $latestBif ? $latestBif->salary_bifurcation_master_id : null;
                }
                // Get calculations
                $bifurcationData = (new SalaryCalculationService)->calculateAttributes($careerHistory->ctc, $masterId);
                $bifurcationData['valid_from'] = $careerHistory->effective_date;
                // Check for subsequent bifurcation
                $nextBifurcation = SalaryBifurcation::where('employee_id', $employee->id)->where('valid_from', '>', $careerHistory->effective_date)->orderBy('valid_from', 'asc')->first();
                if ($nextBifurcation) {
                    $bifurcationData['valid_to'] = Carbon::parse($nextBifurcation->valid_from)->subDay();
                } else {
                    $bifurcationData['valid_to'] = null;
                }
                if ($bifurcation) {
                    $bifurcation->fill($bifurcationData);
                    $bifurcation->update();
                } else {
                    // Fallback to create if none existed
                    $bifurcationData['employee_id'] = $employee->id;
                    SalaryBifurcation::create($bifurcationData);
                }
                if ($oldSalaryBifurcation) {
                    $oldSalaryBifurcation->valid_to = Carbon::parse($careerHistory->effective_date)->subDay();
                    $oldSalaryBifurcation->update();
                }
            }

            return ApiPayload::result('success', 'Updated successfully');
        } else {
            return ApiPayload::result('error', 'Data not saved');
        }
    }

    public function mail(Request $request)
    {
        try {
            $employeeCareer = CareerHistory::where('id', $request->id)->with(['employee:id,fname,mname,lname,email_address', 'department:id,name', 'designation:id,name', 'subDepartment:id,name'])->first();
            $data = ['employee_name' => $employeeCareer->employee->full_name, 'new_designation' => $employeeCareer->designation ? $employeeCareer->designation->name : 'N/A', 'effective_cycle' => $employeeCareer->effective_date, 'department' => $employeeCareer->department ? $employeeCareer->department->name : 'N/A', 'sub_department' => $employeeCareer->subDepartment ? $employeeCareer->subDepartment->name : 'N/A', 'basic_salary' => $employeeCareer->monthly_ctc, 'ctc' => $employeeCareer->ctc, 'additional_details' => null, 'signatory_name' => config('variable.signatory_name'), 'signatory_title' => config('variable.signatory_title'), 'subject' => 'Kudos '.$employeeCareer->employee->full_name.'✌️ You have been Promoted to '.$employeeCareer->designation->name.' Role 🚀'];
            Mail::to($employeeCareer->employee->email_address)->send(new SendCareerUpdate($data));

            return sendResponse([], 'Career update information shared successfully.', 200);
        } catch (Throwable $th) {
            return sendResponse([], $th->getMessage(), $th->getCode());
        }
    }

    public function revokeCareer(Request $request)
    {
        try {
            if (! auth()->user()->hasPermissionTo('career.invalidate')) {
                throw new Exception('Unauthorized Action', 403);
            }
            DB::beginTransaction();
            $careerHistoryId = (int) $request->id;
            if ($careerHistoryId <= 0) {
                throw new Exception('Career update record does not exist. Please check and retry.', 422);
            }
            $careerHistory = CareerHistory::where('id', $careerHistoryId)->first();
            if (is_null($careerHistory)) {
                throw new Exception('Career update record does not exist. Please check and retry.', 404);
            }
            $olderCareerScope = function ($query) use ($careerHistory) {
                $query->where('effective_date', '<', $careerHistory->effective_date)->orWhere(function ($query) use ($careerHistory) {
                    $query->where('effective_date', $careerHistory->effective_date)->where('id', '<', $careerHistory->id);
                });
            };
            $newerCareerExists = CareerHistory::where('employee_id', $careerHistory->employee_id)->where(function ($query) use ($careerHistory) {
                $query->where('effective_date', '>', $careerHistory->effective_date)->orWhere(function ($query) use ($careerHistory) {
                    $query->where('effective_date', $careerHistory->effective_date)->where('id', '>', $careerHistory->id);
                });
            })->exists();
            if ($newerCareerExists) {
                throw new Exception('Only latest career update can be invalidated.', 422);
            }
            $employee = Employee::where('id', $careerHistory->employee_id)->first();
            if (is_null($employee)) {
                throw new Exception('Employee record does not exist. Please check and retry.', 404);
            }
            $hasPreviousDetails = (bool) $careerHistory->has_previous_details;
            $hasWorkUpdate = ! is_null($careerHistory->department_id) || ! is_null($careerHistory->sub_department_id) || ! is_null($careerHistory->designation_id);
            if ($hasWorkUpdate) {
                $needsDepartmentRestore = ! is_null($careerHistory->department_id);
                $needsSubDepartmentRestore = ! is_null($careerHistory->sub_department_id);
                $needsDesignationRestore = ! is_null($careerHistory->designation_id);
                $previousDepartmentId = $careerHistory->previous_department_id;
                $previousSubDepartmentId = $careerHistory->previous_sub_department_id;
                $previousDesignationId = $careerHistory->previous_designation_id;
                $needsDepartmentFallback = $needsDepartmentRestore && ! $hasPreviousDetails && is_null($previousDepartmentId);
                $needsSubDepartmentFallback = $needsSubDepartmentRestore && ! $hasPreviousDetails && is_null($previousSubDepartmentId);
                $needsDesignationFallback = $needsDesignationRestore && ! $hasPreviousDetails && is_null($previousDesignationId);
                $requiresWorkFallback = $needsDepartmentFallback || $needsSubDepartmentFallback || $needsDesignationFallback;
                if ($requiresWorkFallback) {
                    $previousWorkCareer = $this->findPreviousCareer($careerHistory, $olderCareerScope, ['department_id', 'sub_department_id', 'designation_id']);
                    if (! is_null($previousWorkCareer)) {
                        if ($needsDepartmentFallback && is_null($previousDepartmentId)) {
                            $previousDepartmentId = $previousWorkCareer->department_id;
                        }
                        if ($needsSubDepartmentFallback && is_null($previousSubDepartmentId)) {
                            $previousSubDepartmentId = $previousWorkCareer->sub_department_id;
                        }
                        if ($needsDesignationFallback && is_null($previousDesignationId)) {
                            $previousDesignationId = $previousWorkCareer->designation_id;
                        }
                    }
                }
                if ($needsDepartmentFallback && is_null($previousDepartmentId) || $needsSubDepartmentFallback && is_null($previousSubDepartmentId) || $needsDesignationFallback && is_null($previousDesignationId)) {
                    throw new Exception('Unable to restore previous designation details.', 422);
                }
                if ($needsDepartmentRestore) {
                    $employee->department_id = $previousDepartmentId;
                }
                if ($needsSubDepartmentRestore) {
                    $employee->sub_department_id = $previousSubDepartmentId;
                }
                if ($needsDesignationRestore) {
                    $employee->designation_id = $previousDesignationId;
                }
            }
            $hasSalaryUpdate = ! is_null($careerHistory->monthly_ctc) || ! is_null($careerHistory->ctc);
            if ($hasSalaryUpdate) {
                $needsBasicSalaryRestore = ! is_null($careerHistory->monthly_ctc);
                $needsCtcRestore = ! is_null($careerHistory->ctc);
                $previousBasicSalary = $careerHistory->previous_monthly_ctc;
                $previousCtc = $careerHistory->previous_ctc;
                $effectiveDate = Carbon::parse($careerHistory->effective_date)->format('Y-m-d');
                $previousDate = Carbon::parse($careerHistory->effective_date)->subDay()->format('Y-m-d');
                $sameDateBifurcations = SalaryBifurcation::where('employee_id', $careerHistory->employee_id)->where('valid_from', $effectiveDate)->orderByDesc('id')->get();
                $invalidBifurcationIds = collect();
                if ($sameDateBifurcations->isNotEmpty()) {
                    $activeSameDateBifurcations = $sameDateBifurcations->whereNull('valid_to')->pluck('id')->values();
                    $invalidBifurcationIds = $activeSameDateBifurcations->isNotEmpty() ? $activeSameDateBifurcations : collect([$sameDateBifurcations->first()->id]);
                    SalaryBifurcation::whereIn('id', $invalidBifurcationIds->all())->delete();
                }
                $previousBifurcationBaseQuery = SalaryBifurcation::where('employee_id', $careerHistory->employee_id)->when($invalidBifurcationIds->isNotEmpty(), function ($query) use ($invalidBifurcationIds) {
                    $query->whereNotIn('id', $invalidBifurcationIds->all());
                });
                $previousBifurcation = (clone $previousBifurcationBaseQuery)->whereDate('valid_to', $previousDate)->orderByDesc('valid_from')->orderByDesc('id')->first();
                if (is_null($previousBifurcation)) {
                    $previousBifurcation = (clone $previousBifurcationBaseQuery)->whereDate('valid_from', '<=', $previousDate)->where(function ($query) use ($previousDate) {
                        $query->whereNull('valid_to')->orWhereDate('valid_to', '>=', $previousDate);
                    })->orderByDesc('valid_from')->orderByDesc('id')->first();
                }
                if (is_null($previousBifurcation)) {
                    $previousBifurcation = (clone $previousBifurcationBaseQuery)->whereDate('valid_from', '<', $effectiveDate)->orderByDesc('valid_from')->orderByDesc('id')->first();
                }
                $needsBasicSalaryFallback = $needsBasicSalaryRestore && ! $hasPreviousDetails && is_null($previousBasicSalary);
                $needsCtcFallback = $needsCtcRestore && ! $hasPreviousDetails && is_null($previousCtc);
                $requiresSalaryFallback = $needsBasicSalaryFallback || $needsCtcFallback;
                if ($requiresSalaryFallback) {
                    $previousSalaryCareer = $this->findPreviousCareer($careerHistory, $olderCareerScope, ['monthly_ctc', 'ctc'])->latest('effective_date')->first();
                    if ($previousSalaryCareer) {
                        if ($needsBasicSalaryRestore) {
                            $previousBasicSalary = $previousSalaryCareer->monthly_ctc;
                        }
                        if ($needsCtcFallback && is_null($previousCtc)) {
                            $previousCtc = $previousSalaryCareer->ctc;
                        }
                    }
                }
                if (! is_null($previousBifurcation)) {
                    if ($needsBasicSalaryFallback && is_null($previousBasicSalary) && ! is_null($previousBifurcation->fixed_salary)) {
                        $previousBasicSalary = (float) $previousBifurcation->fixed_salary * 12;
                    }
                    if ($needsCtcFallback && is_null($previousCtc) && ! is_null($previousBifurcation->ctc)) {
                        $previousCtc = $previousBifurcation->ctc;
                    }
                }
                if ($needsBasicSalaryFallback && is_null($previousBasicSalary) || $needsCtcFallback && is_null($previousCtc)) {
                    throw new Exception('Unable to restore previous salary details.', 422);
                }
                if ($needsBasicSalaryRestore) {
                    $employee->basic_salary = $previousBasicSalary;
                }
                if ($needsCtcRestore) {
                    $employee->ctc = $previousCtc;
                }
                if (! is_null($previousBifurcation)) {
                    if (! is_null($previousBifurcation->valid_to)) {
                        $previousBifurcation->valid_to = null;
                        $previousBifurcation->save();
                    }
                    // $otherActiveBifurcations = SalaryBifurcation::where('employee_id', $careerHistory->employee_id)
                    //     ->when($invalidBifurcationIds->isNotEmpty(), function ($query) use ($invalidBifurcationIds) {
                    //         $query->whereNotIn('id', $invalidBifurcationIds->all());
                    //     })
                    //     ->whereNull('valid_to')
                    //     ->where('id', '!=', $previousBifurcation->id)
                    //     ->lockForUpdate()
                    //     ->get();
                    // foreach ($otherActiveBifurcations as $activeBifurcation) {
                    //     $activeBifurcation->valid_to = $activeBifurcation->valid_from > $previousDate
                    //         ? $activeBifurcation->valid_from
                    //         : $previousDate;
                    //     $activeBifurcation->save();
                    // }
                }
            }
            $employee->save();
            $careerHistory->delete();
            DB::commit();

            return sendResponse([], 'Career update invalidated successfully.', 200);
        } catch (Throwable $th) {
            DB::rollBack();
            $errorCode = (int) $th->getCode();
            $statusCode = $errorCode >= 100 && $errorCode <= 599 ? $errorCode : 500;

            return sendResponse([], $th->getMessage(), $statusCode);
        }
    }

    private function findPreviousCareer(CareerHistory $careerHistory, \Closure $olderCareerScope, array $columns): ?CareerHistory
    {
        return CareerHistory::where('employee_id', $careerHistory->employee_id)->where($olderCareerScope)->where(function ($query) use ($columns) {
            foreach ($columns as $index => $column) {
                if ($index === 0) {
                    $query->whereNotNull($column);

                    continue;
                }
                $query->orWhereNotNull($column);
            }
        })->orderByDesc('effective_date')->orderByDesc('id')->first();
    }
}
