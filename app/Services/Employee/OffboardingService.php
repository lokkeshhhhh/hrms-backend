<?php

namespace App\Services\Employee;

use App\Enums\Employee\EmployeeStatus;
use App\Enums\Employee\ExitStatus;
use App\Enums\Employee\ExitType;
use App\Models\Employee;
use App\Models\EmployeeDocumentType;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Throwable;

final class OffboardingService
{
    public function __construct(
        private readonly DocumentService $documents,
        private readonly EmployeeAccountService $accounts,
    ) {}

    public function finishDeboard(int $id, array $files, int $actor, array $metadata): void
    {
        $paths = [];
        try {
            DB::transaction(function () use ($id, $files, $actor, $metadata, &$paths) {
                $employee = Employee::query()->lockForUpdate()->findOrFail($id);
                if ($employee->exit_status !== ExitStatus::Pending) {
                    return;
                }
                abort_unless($employee->exit_type, 422, 'Record the employee’s separation before deboarding.');
                if ($files !== []) {
                    $type = EmployeeDocumentType::active()->sharedLock()->find((int) config('variable.other_employee_document_type_id'));
                    abort_unless($type, 422, 'Configure the other document type before storing offboarding documents.');
                    foreach ($files as $key => $file) {
                        $request = $this->documents->requestDocument($employee, $type, str_replace('_', ' ', $key), $actor);
                        $this->documents->saveUpload($request, $file, $paths, $actor, $metadata[$key] ?? []);
                    }
                }
                $employee->update(['status' => EmployeeStatus::exiting($employee->exit_type, ExitStatus::Deboarded)]);
                $this->accounts->syncMailboxSuspension($employee, true);
            });
        } catch (Throwable $error) {
            $this->documents->discardUploads($paths);
            throw $error;
        }
    }

    public function saveResignation(array $data, bool $canChangeExitDetails): void
    {
        DB::transaction(function () use ($data, $canChangeExitDetails) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($data['id']);
            abort_if($employee->exit_status === ExitStatus::Settled, 422, 'This employee’s settlement is complete.');
            $employee->fill(Arr::only($data, ['deboarding_date', 'fnf_date']) + ['fnf_date' => null]);
            if ($canChangeExitDetails) {
                $type = ExitType::from($data['exit_type']);
                $employee->status = EmployeeStatus::exiting($type, $employee->exit_status, $employee->is_suspended);
                $fields = ['resignation_date', 'opted_for_buyout', 'buyout_amount', 'resignation_acceptance_date', 'notice_period_duration'];
                $employee->fill(Arr::only($data, $fields) + array_fill_keys($fields, null));
            }
            abort_unless($employee->exit_type, 422, 'Record the employee’s separation first.');
            $employee->save();

            if ($employee->deboarding_date && $employee->deboarding_date < today()->toDateString() && ! $employee->is_suspended) {
                $this->accounts->setSuspension($employee, true);
            }
        });
    }

    public function revokeResignation(int $id): void
    {
        DB::transaction(function () use ($id) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($id);
            abort_if($employee->exit_status === ExitStatus::Settled, 422, 'This employee’s settlement is complete.');
            if (! $employee->exit_type) {
                return;
            }
            $employee->update([
                'status' => $employee->activeStatus(),
                'resignation_date' => null,
                'opted_for_buyout' => null,
                'buyout_amount' => null,
                'resignation_acceptance_date' => null,
                'notice_period_duration' => null,
                'deboarding_date' => null,
                'fnf_date' => null,
            ]);
            $this->accounts->syncMailboxSuspension($employee, false);
        });
    }

    public function extendNoticePeriod(Employee $employee, array $data): void
    {
        DB::transaction(function () use ($employee, $data) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            abort_unless($employee->exit_type && $employee->exit_status === ExitStatus::Pending, 422, 'A pending separation is required to extend notice.');
            $employee->fill($data + ['fnf_date' => null]);
            $this->accounts->setSuspension($employee, false);
        });
    }

    public function getDuesData(Employee $employee): array
    {
        $employee->load([
            'assignedAssets:id,employee_id,is_recovered,asset_stock_id,assigned_on' => [
                'assetStock:id,asset_type_id,serial_number,asset_code' => [
                    'assetType:id,brand,model',
                ],
            ],
            'Salaries' => fn ($query) => $query->where('status', 2),
        ]);

        return [
            'unrecovered_assets' => $employee->assignedAssets,
            'on_hold_salaries' => $employee->Salaries,
        ];
    }

    public function completeFnf(Employee $employee): void
    {
        DB::transaction(function () use ($employee) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            if ($employee->exit_status === ExitStatus::Settled) {
                return;
            }

            abort_unless($employee->exit_type, 422, 'Record the employee’s separation before settlement.');
            $employee->update(['status' => EmployeeStatus::exiting($employee->exit_type, ExitStatus::Settled)]);
            $employee->user?->update(['status' => false]);
            $this->accounts->syncMailboxSuspension($employee, true);
        });
    }
}
