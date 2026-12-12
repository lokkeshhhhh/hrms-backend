<?php

namespace App\Services\Employee;

use App\Enums\Employee\EmployeeStatus;
use App\Enums\Employee\ExitStatus;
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

    public function finishDeboard(int $id, array $files): void
    {
        $paths = [];
        try {
            DB::transaction(function () use ($id, $files, &$paths) {
                $employee = Employee::query()->lockForUpdate()->findOrFail($id);
                if ($employee->exit_status !== ExitStatus::Pending) {
                    return;
                }
                if ($files !== []) {
                    $type = EmployeeDocumentType::active()->find((int) config('variable.other_employee_document_type_id'));
                    abort_unless($type, 422, 'Configure the other document type before storing offboarding documents.');
                    foreach ($files as $key => $file) {
                        $document = $employee->employeeDocuments()->make([
                            'employee_document_type_id' => $type->id,
                            'document_field' => str_replace('_', ' ', $key),
                        ]);
                        $this->documents->saveUpload($document, $file, $paths);
                    }
                }
                $employee->update(['exit_status' => ExitStatus::Deboarded]);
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
                $fields = ['exit_type', 'resignation_date', 'opted_for_buyout', 'buyout_amount', 'resignation_acceptance_date', 'notice_period_duration'];
                $employee->fill(Arr::only($data, $fields) + array_fill_keys($fields, null));
            }
            $employee->save();

            if ($employee->deboarding_date < today()->toDateString() && ! $employee->is_suspended) {
                $this->accounts->setSuspension($employee, true);
            }
        });
    }

    public function revokeResignation(int $id): void
    {
        DB::transaction(function () use ($id) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($id);
            abort_if($employee->exit_status === ExitStatus::Settled, 422, 'This employee’s settlement is complete.');
            $employee->update([
                'exit_type' => null,
                'exit_status' => ExitStatus::Pending,
                'resignation_date' => null,
                'opted_for_buyout' => null,
                'buyout_amount' => null,
                'resignation_acceptance_date' => null,
                'notice_period_duration' => null,
                'deboarding_date' => null,
                'fnf_date' => null,
            ]);
        });
    }

    public function extendNoticePeriod(Employee $employee, array $data): void
    {
        DB::transaction(function () use ($employee, $data) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            abort_if($employee->exit_status === ExitStatus::Settled, 422, 'This employee’s settlement is complete.');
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

            $employee->fill(['status' => EmployeeStatus::Inactive, 'exit_status' => ExitStatus::Settled]);
            $employee->user?->update(['status' => false]);
            $this->accounts->setSuspension($employee, true);
        });
    }
}
