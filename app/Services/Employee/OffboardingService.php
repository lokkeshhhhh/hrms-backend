<?php

namespace App\Services\Employee;

use App\Enums\Employee\EmployeeStatus;
use App\Enums\Employee\ExitStatus;
use App\Enums\Employee\ExitType;
use App\Enums\Permission;
use App\Models\Employee;
use App\Models\EmployeeDocumentType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Throwable;

final class OffboardingService
{
    public function __construct(
        private readonly DocumentService $documents,
        private readonly EmployeeAccountService $accounts,
        private readonly OffboardingReadinessService $readiness,
    ) {}

    /**
     * Checks exit readiness, saves any clearance documents, dates deboarding, and disables HRMS access.
     */
    public function finishDeboard(int $id, array $files, int $actor, array $metadata): void
    {
        $paths = [];
        try {
            DB::transaction(function () use ($id, $files, $actor, $metadata, &$paths) {
                $employee = Employee::query()->lockForUpdate()->findOrFail($id);
                if ($employee->exit_status !== ExitStatus::Pending) {
                    return;
                }
                $this->readiness->enforce($employee, 'deboard');
                if ($files !== []) {
                    $type = EmployeeDocumentType::active()->sharedLock()->find((int) config('variable.other_employee_document_type_id'));
                    abort_unless($type, 422, 'Configure the other document type before storing offboarding documents.');
                    foreach ($files as $key => $file) {
                        $request = $this->documents->requestDocument($employee, $type, str_replace('_', ' ', $key), $actor);
                        $this->documents->saveUpload($request, $file, $paths, $actor, $metadata[$key] ?? []);
                    }
                }
                $employee->update([
                    'status' => EmployeeStatus::exiting($employee->exit_type, ExitStatus::Deboarded),
                    'deboarding_date' => today()->toDateString(),
                ]);
                $this->accounts->setSuspension($employee, true);
            });
        } catch (Throwable $error) {
            $this->documents->discardUploads($paths);
            throw $error;
        }
    }

    /**
     * Records or edits a pending resignation or termination and suspends access if the last working date has passed.
     */
    public function saveResignation(array $data, bool $canChangeExitDetails): void
    {
        DB::transaction(function () use ($data, $canChangeExitDetails) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($data['id']);
            abort_unless($employee->exit_status === ExitStatus::Pending, 422, 'Deboarded or settled separations cannot be changed.');
            $newSeparation = $employee->exit_type === null;
            abort_if($newSeparation && ! in_array($employee->status, [EmployeeStatus::Active, EmployeeStatus::Probation], true),
                422, 'Separation requires an existing employment relationship.');
            $employee->fill(Arr::only($data, ['last_working_date', 'fnf_date']));
            if ($canChangeExitDetails) {
                $type = ExitType::from($data['separation_type']);
                if ($newSeparation && ! filled($data[$type === ExitType::Termination ? 'termination_date' : 'resignation_date'] ?? null)
                    && ! ($type === ExitType::Termination && filled($data['resignation_date'] ?? null))) {
                    throw ValidationException::withMessages(['separation_date' => 'Record the effective separation date.']);
                }
                $employee->separation_type = $type;
                $employee->status = EmployeeStatus::exiting($type);
                $fields = ['resignation_date', 'termination_date', 'opted_for_buyout', 'buyout_amount', 'resignation_acceptance_date', 'notice_period_days'];
                $employee->fill(Arr::only($data, $fields));
                if ($type === ExitType::Termination && empty($data['termination_date']) && filled($data['resignation_date'] ?? null)) {
                    $employee->termination_date = $data['resignation_date'];
                    $employee->resignation_date = null;
                }
            }
            $employee->fill(Arr::only($data, 'separation_reason'));
            abort_unless($employee->exit_type, 422, 'Record the employee’s separation first.');
            $this->validateDates($employee);
            if ($employee->isDirty(['separation_type', 'last_working_date', 'resignation_date', 'termination_date'])) {
                $review = $employee->offboarding_review ?? [];
                unset($review['separation_approval']);
                $employee->forceFill(['offboarding_review' => (object) $review]);
            }
            $employee->save();
            app(EmploymentSetupService::class)->initializeLeaveQuotas($employee);

            if ($employee->last_working_date < today()->toDateString()) {
                $this->accounts->setSuspension($employee, true);
            }
        });
    }

    /**
     * Clears an eligible pending resignation and restores the employment status while preserving account access settings.
     */
    public function revokeResignation(int $id): void
    {
        DB::transaction(function () use ($id) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($id);
            abort_if($employee->exit_status !== ExitStatus::Pending || $employee->exit_type === ExitType::Termination
                || ($employee->last_working_date !== null && $employee->last_working_date < today()->toDateString()),
                422, 'Only a pending resignation before the last working date can be revoked.');
            if (! $employee->exit_type) {
                return;
            }
            $employee->update($employee->activationDetails() + [
                'separation_type' => null,
                'separation_reason' => null,
                'last_working_date' => null,
                'resignation_date' => null,
                'opted_for_buyout' => null,
                'buyout_amount' => null,
                'resignation_acceptance_date' => null,
                'notice_period_days' => null,
                'deboarding_date' => null,
                'fnf_date' => null,
            ]);
            $employee->forceFill(['offboarding_review' => (object) []])->save();
            app(EmploymentSetupService::class)->initializeLeaveQuotas($employee);
        });
    }

    /**
     * Moves an unexpired notice period to a later date and clears approval for the previous dates.
     */
    public function extendNoticePeriod(Employee $employee, array $data): void
    {
        DB::transaction(function () use ($employee, $data) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            abort_unless($employee->exit_type && $employee->exit_status === ExitStatus::Pending, 422, 'A pending separation is required to extend notice.');
            $revised = CarbonImmutable::parse($data['last_working_date'])->toDateString();
            abort_unless($employee->last_working_date !== null && $revised > $employee->last_working_date
                && $employee->last_working_date >= today()->toDateString(), 422, 'Extend a current notice period to a later date.');
            $employee->fill($data);
            $this->validateDates($employee);
            $review = $employee->offboarding_review ?? [];
            unset($review['separation_approval']);
            $employee->forceFill(['offboarding_review' => (object) $review])->save();
            app(EmploymentSetupService::class)->initializeLeaveQuotas($employee);
        });
    }

    /**
     * Checks that separation and notice dates are consistent with joining and resignation acceptance.
     */
    private function validateDates(Employee $employee): void
    {
        $last = CarbonImmutable::parse($employee->last_working_date)->toDateString();
        $effectiveDate = $employee->separation_type === ExitType::Termination ? $employee->termination_date : $employee->resignation_date;
        if ($employee->joining_date === null || $last < $employee->joining_date || ($effectiveDate !== null && $last < CarbonImmutable::parse($effectiveDate)->toDateString())) {
            throw ValidationException::withMessages(['last_working_date' => 'The last working date must be on or after joining and the separation record date.']);
        }
        if ($employee->resignation_date && $employee->resignation_acceptance_date
            && CarbonImmutable::parse($employee->resignation_acceptance_date)->lt(CarbonImmutable::parse($employee->resignation_date))) {
            throw ValidationException::withMessages(['resignation_acceptance_date' => 'The acceptance date must be on or after the resignation date.']);
        }
    }

    /**
     * Returns unrecovered assigned assets and on-hold salaries for the employee's clearance review.
     */
    public function getDuesData(Employee $employee): array
    {
        $assets = Schema::hasTable('assets') ? $employee->assignedAssets()
            ->select(['uuid', 'asset_stock_id', 'assigned_on'])
            ->with('assetStock:id,serial_number,asset_code')->get()->map(fn ($asset) => [
                'id' => $asset->uuid, 'assigned_on' => $asset->assigned_on,
                'serial_number' => $asset->assetStock?->serial_number, 'asset_code' => $asset->assetStock?->asset_code,
            ]) : [];
        $salaries = Schema::hasTable('salaries') ? $employee->salaries()->where('status', 2)
            ->get(['uuid', 'salary_date', 'total_salary', 'is_fully_paid'])
            ->map(fn ($salary) => ['id' => $salary->uuid, 'date' => $salary->salary_date,
                'total_salary' => $salary->total_salary, 'fully_paid' => (bool) $salary->is_fully_paid]) : [];

        return ['unrecovered_assets' => $assets, 'on_hold_salaries' => $salaries];
    }

    /**
     * Closes and timestamps an exit after deboarding, clearance, approval, and payment recording are complete.
     */
    public function completeFnf(Employee $employee, User $actor): void
    {
        abort_unless($actor->can(Permission::EmployeeSettlementComplete->value), 403);
        DB::transaction(function () use ($employee, $actor) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            if ($employee->exit_status === ExitStatus::Settled) {
                return;
            }
            $this->readiness->enforce($employee, 'close');
            $employee->forceFill([
                'status' => EmployeeStatus::exiting($employee->exit_type, ExitStatus::Settled),
                'fnf_completed_at' => now(),
            ])->save();
            $this->accounts->setSuspension($employee, true);
            activity('settlement')->performedOn($employee)->causedBy($actor)->event('closed')->log('Employee settlement closed');
        });
    }
}
