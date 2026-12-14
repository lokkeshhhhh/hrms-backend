<?php

namespace App\Services\Salaries;

use App\Enums\Employee\EmploymentType;
use App\Models\SalaryBifurcationMaster;
use App\Support\ApiPayload;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;

class SalaryBifurcationMasterService
{
    /**
     * Lists salary component templates for the module overview.
     */
    public function index()
    {
        $masters = SalaryBifurcationMaster::withCount('salaryBifurcations')->get();

        return compact('masters');
    }

    /**
     * Returns an empty form payload for creating a salary component template.
     */
    public function create()
    {
        return [];
    }

    /**
     * Creates a salary component template from the submitted data.
     */
    public function store(Request $request)
    {
        $validated = $request->validate(['name' => 'required|string|max:255', 'employment_type' => ['required', new Enum(EmploymentType::class)], 'tds_percentage' => 'required_if:employment_type,3|nullable|numeric|min:0|max:100', 'tds_section' => 'required_if:employment_type,3|nullable|string|max:255', 'basic_percentage' => 'required_if:employment_type,1,2|nullable|numeric|min:50|max:100', 'pf_type' => 'required_if:employment_type,1,2|nullable|integer|in:1,2,3', 'pf_percentage' => 'required_if:pf_type,2|nullable|numeric|min:0.1|max:12', 'cnps_percentage' => 'required_if:employment_type,1,2|nullable|numeric|min:0|max:14', 'is_esic_not_applicable' => 'nullable|boolean']);
        $validated['is_esic_not_applicable'] = $request->has('is_esic_not_applicable');
        $empType = $validated['employment_type'] instanceof EmploymentType ? $validated['employment_type'] : EmploymentType::tryFrom($validated['employment_type']);
        if ($empType === EmploymentType::PROFESSIONAL) {
            $validated['basic_percentage'] = null;
            $validated['pf_type'] = null;
            $validated['pf_percentage'] = null;
            $validated['cnps_percentage'] = null;
        } elseif ($empType === EmploymentType::STIPEND) {
            $validated['tds_percentage'] = null;
            $validated['tds_section'] = null;
            $validated['basic_percentage'] = null;
            $validated['pf_type'] = null;
            $validated['pf_percentage'] = null;
            $validated['cnps_percentage'] = null;
        } else {
            $validated['tds_percentage'] = null;
            $validated['tds_section'] = null;
            if ((int) ($validated['pf_type'] ?? 0) !== SalaryBifurcationMaster::PF_TYPE_PERCENTAGE) {
                $validated['pf_percentage'] = null;
            }
        }
        SalaryBifurcationMaster::create($validated);

        return ApiPayload::result('message', 'Salary Bifurcation Master created successfully.');
    }

    /**
     * Loads the salary component template for editing.
     */
    public function edit($id)
    {
        $master = SalaryBifurcationMaster::findOrFail($id);
        if ($master->salaryBifurcations()->exists()) {
            return ApiPayload::result('error', 'This master cannot be edited/updated because it is currently in use.');
        }

        return compact('master');
    }

    /**
     * Saves changes to the selected salary component template.
     */
    public function update(Request $request, $id)
    {
        $master = SalaryBifurcationMaster::findOrFail($id);
        if ($master->salaryBifurcations()->exists()) {
            return ApiPayload::result('error', 'This master cannot be updated because it is currently in use.');
        }
        $validated = $request->validate(['name' => 'required|string|max:255', 'employment_type' => ['required', new Enum(EmploymentType::class)], 'tds_percentage' => 'required_if:employment_type,3|nullable|numeric|min:0|max:100', 'tds_section' => 'required_if:employment_type,3|nullable|string|max:255', 'basic_percentage' => 'required_if:employment_type,1,2|nullable|numeric|min:50|max:100', 'pf_type' => 'required_if:employment_type,1,2|nullable|integer|in:1,2,3', 'pf_percentage' => 'required_if:pf_type,2|nullable|numeric|min:0.1|max:12', 'cnps_percentage' => 'required_if:employment_type,1,2|nullable|numeric|min:0|max:14', 'is_esic_not_applicable' => 'nullable|boolean']);
        $validated['is_esic_not_applicable'] = $request->has('is_esic_not_applicable');
        $empType = $validated['employment_type'] instanceof EmploymentType ? $validated['employment_type'] : EmploymentType::tryFrom($validated['employment_type']);
        if ($empType === EmploymentType::PROFESSIONAL) {
            $validated['basic_percentage'] = null;
            $validated['pf_type'] = null;
            $validated['pf_percentage'] = null;
            $validated['cnps_percentage'] = null;
        } elseif ($empType === EmploymentType::STIPEND) {
            $validated['tds_percentage'] = null;
            $validated['tds_section'] = null;
            $validated['basic_percentage'] = null;
            $validated['pf_type'] = null;
            $validated['pf_percentage'] = null;
            $validated['cnps_percentage'] = null;
        } else {
            $validated['tds_percentage'] = null;
            $validated['tds_section'] = null;
            if ((int) ($validated['pf_type'] ?? 0) !== SalaryBifurcationMaster::PF_TYPE_PERCENTAGE) {
                $validated['pf_percentage'] = null;
            }
        }
        $master->update($validated);

        return ApiPayload::result('message', 'Salary Bifurcation Master updated successfully.');
    }

    /**
     * Removes the selected salary component template.
     */
    public function destroy($id)
    {
        $master = SalaryBifurcationMaster::findOrFail($id);
        if ($master->salaryBifurcations()->exists()) {
            return ApiPayload::result('error', 'This master cannot be deleted because it is currently in use.');
        }
        $master->delete();

        return ApiPayload::result('message', 'Salary Bifurcation Master deleted successfully.');
    }

    /**
     * Returns details for the selected salary component template.
     */
    public function show(int $id)
    {
        return ['salaryBifurcationMaster' => SalaryBifurcationMaster::findOrFail($id)];
    }
}
