<?php

use App\Enums\Permission as P;
use App\Http\Controllers\Api\Leaves\HolidayController;
use App\Http\Controllers\Api\Leaves\LeaveController;
use App\Http\Controllers\Api\Leaves\LeavePolicyController;
use App\Http\Controllers\Api\Leaves\LeaveQuotaController;
use App\Http\Controllers\Api\Leaves\LeaveScheduleController;
use App\Http\Controllers\Api\Leaves\LeaveTypeController;
use App\Http\Controllers\Api\Leaves\LeaveYearController;
use App\Http\Middleware\FormatApiResponse;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'active.user', FormatApiResponse::class])->group(function () {
    Route::prefix('leaves')->name('leaves.')->controller(LeaveController::class)->group(function () {
        $read = P::LeaveRead->middleware(P::LeaveReadAll, P::LeaveManagerApprove);
        Route::get('/', 'index')->name('index')->middleware($read);
        Route::get('me', 'index')->defaults('view', 'me')->name('me')->middleware(P::LeaveRead->middleware());
        Route::get('filter', 'index')->name('filter')->middleware($read);
        Route::get('calendar', 'index')->name('calendar')->middleware($read);
        Route::get('summary', 'statistics')->name('summary')->middleware($read);
        Route::get('statistics', 'statistics')->name('statistics')->middleware($read);
        Route::get('approval-queue', 'index')->defaults('view', 'queue')->name('approval-queue')
            ->middleware(P::LeaveUpdateStatus->middleware(P::LeaveManagerApprove));
        Route::get('application-options', 'applicationOptions')->name('application-options')->middleware(P::LeaveCreate->middleware());
        Route::get('employees/{employee}/types', 'applicationOptions')->name('employees.types')->middleware(P::LeaveCreate->middleware());
        Route::get('policy', 'applicationOptions')->name('policy')->middleware(P::LeaveCreate->middleware());
        Route::post('preview', 'preview')->name('preview')->middleware(P::LeaveCreate->middleware());
        Route::post('/', 'store')->name('store')->middleware(P::LeaveCreate->middleware());

        Route::prefix('{leave}')->where(['leave' => '[0-9a-fA-F-]{36}'])->group(function () use ($read) {
            Route::get('/', 'show')->name('show')->middleware($read);
            Route::match(['PATCH', 'PUT'], '/', 'update')->name('update')->middleware(P::LeaveUpdate->middleware());
            Route::delete('/', 'destroy')->name('destroy')->middleware(P::LeaveDelete->middleware());
            $review = P::LeaveUpdateStatus->middleware(P::LeaveManagerApprove);
            foreach (['approve', 'reject', 'approve-cancellation', 'reject-cancellation', 'sanction', 'request-information', 'mark-unsanctioned'] as $action) {
                Route::post($action, 'action')->defaults('actionName', $action)->name($action)->middleware($review);
            }
            Route::post('assign-approver', 'action')->defaults('actionName', 'assign-approver')->name('assign-approver')->middleware(P::LeaveAssign->middleware());
            Route::post('cancel', 'action')->defaults('actionName', 'cancel')->name('cancel')->middleware(P::LeaveCancel->middleware());
            Route::post('provide-information', 'action')->defaults('actionName', 'provide-information')->name('provide-information')->middleware(P::LeaveUpdate->middleware());
            foreach (['approvals', 'remarks', 'attachments'] as $relation) {
                Route::get($relation, 'related')->defaults('relation', $relation)->name($relation)->middleware($read);
            }
            Route::get('attachments/{attachment}/download', 'attachment')->whereUuid('attachment')->name('attachment.download')->middleware($read);
            Route::get('attachment', 'attachment')->name('attachment')->middleware($read);
            Route::get('current-quota', 'warnings')->name('current-quota.show')->middleware($read);
            Route::get('managers', 'managers')->name('managers.index')->middleware(P::LeaveAssign->middleware());
            Route::post('manager-notifications', 'notify')->defaults('recipient', 'managers')->name('manager-notifications.store')->middleware(P::LeaveAssign->middleware());
            Route::patch('status', 'action')->defaults('actionName', 'status')->name('status.update')->middleware($review);
            Route::post('unsanctioned', 'action')->defaults('actionName', 'mark-unsanctioned')->name('unsanctioned.store')->middleware($review);
            Route::post('information-request', 'action')->defaults('actionName', 'request-information')->name('information-request.store')->middleware($review);
            Route::put('manager', 'action')->defaults('actionName', 'legacy-assign')->name('manager.update')->middleware(P::LeaveAssign->middleware());
        });
        Route::prefix('approvals')->name('approvals.')->middleware(P::LeaveManagerApprove->middleware())->group(function () {
            Route::get('/', 'index')->defaults('view', 'manager')->name('index');
            Route::patch('{leave}/status', 'action')->defaults('actionName', 'status')->name('status.update');
            Route::post('{leave}/sanction', 'action')->defaults('actionName', 'sanction')->name('sanction.store');
            Route::post('{leave}/information-request', 'action')->defaults('actionName', 'request-information')->name('information-request.store');
            Route::get('{leave}/current-quota', 'warnings')->name('current-quota.show');
            Route::post('{leave}/employee-notifications', 'notify')->defaults('recipient', 'employee')->name('employee-notifications.store');
        });
    });
    Route::get('manager/leaves', [LeaveController::class, 'index'])->defaults('view', 'manager')->name('manager.leaves')
        ->middleware(P::LeaveManagerApprove->middleware());

    foreach (['leave-types' => 'leave-types.', 'leaves/types' => 'leaves.types.'] as $prefix => $name) {
        Route::prefix($prefix)->name($name)->controller(LeaveTypeController::class)->group(function () {
            Route::get('/', 'index')->name('index')->middleware(P::LeaveTypeRead->middleware());
            Route::post('/', 'store')->name('store')->middleware(P::LeaveTypeCreate->middleware());
            Route::get('{leaveType}', 'show')->name('show')->middleware(P::LeaveTypeRead->middleware());
            Route::patch('{leaveType}', 'update')->name('update')->middleware(P::LeaveTypeUpdate->middleware());
            Route::delete('{leaveType}', 'destroy')->name('destroy')->middleware(P::LeaveTypeDelete->middleware());
        });
    }
    Route::prefix('leave-policies')->name('leave-policies.')->controller(LeavePolicyController::class)->group(function () {
        Route::get('/', 'index')->name('index')->middleware(P::LeavePolicyRead->middleware());
        Route::post('/', 'store')->name('store')->middleware(P::LeavePolicyCreate->middleware());
        Route::get('{leavePolicy}', 'show')->name('show')->middleware(P::LeavePolicyRead->middleware());
        Route::patch('{leavePolicy}', 'update')->name('update')->middleware(P::LeavePolicyUpdate->middleware());
        Route::delete('{leavePolicy}', 'destroy')->name('destroy')->middleware(P::LeavePolicyDelete->middleware());
        Route::post('{leavePolicy}/duplicate', 'duplicate')->name('duplicate')->middleware(P::LeavePolicyCreate->middleware());
        foreach (['publish', 'archive'] as $action) {
            Route::post('{leavePolicy}/'.$action, $action)->name($action)->middleware(P::LeavePolicyUpdate->middleware());
        }
        foreach (['versions', 'rules', 'employees'] as $relation) {
            Route::get('{leavePolicy}/'.$relation, $relation)->name($relation)->middleware(P::LeavePolicyRead->middleware());
        }
        Route::post('{leavePolicy}/rules', 'storeRule')->name('rules.store')->middleware(P::LeavePolicyUpdate->middleware());
        Route::patch('{leavePolicy}/rules/{rule}', 'updateRule')->name('rules.update')->middleware(P::LeavePolicyUpdate->middleware());
        Route::delete('{leavePolicy}/rules/{rule}', 'destroyRule')->name('rules.destroy')->middleware(P::LeavePolicyUpdate->middleware());
    });
    Route::prefix('leave-policy-assignments')->name('leave-policy-assignments.')->controller(LeavePolicyController::class)
        ->middleware(P::LeavePolicyAssign->middleware())->group(function () {
            Route::get('/', 'assignments')->name('index');
            Route::post('/', 'assign')->name('store');
            Route::post('bulk', 'bulk')->name('bulk');
            Route::patch('{assignment}', 'assign')->name('update');
            Route::delete('{assignment}', 'removeAssignment')->name('destroy');
        });
    Route::get('employees/{employee}/leave-policy', [LeavePolicyController::class, 'employee'])->name('employee.leave-policy')
        ->middleware(P::LeaveRead->middleware(P::LeavePolicyRead));
    Route::get('leave-work-schedules', [LeaveScheduleController::class, 'index'])->name('leave-work-schedules.index')->middleware(P::LeavePolicyAssign->middleware());
    Route::post('leave-work-schedules', [LeaveScheduleController::class, 'store'])->name('leave-work-schedules.store')->middleware(P::LeavePolicyAssign->middleware());

    Route::prefix('leave-years')->name('leave-years.')->controller(LeaveYearController::class)->group(function () {
        Route::get('/', 'index')->name('index')->middleware(P::LeaveYearRead->middleware());
        Route::post('/', 'store')->name('store')->middleware(P::LeaveYearCreate->middleware());
        Route::get('{year}', 'show')->name('show')->middleware(P::LeaveYearRead->middleware());
        Route::patch('{year}', 'update')->name('update')->middleware(P::LeaveYearUpdate->middleware());
        Route::delete('{year}', 'destroy')->name('destroy')->middleware(P::LeaveYearDelete->middleware());
        Route::post('{year}/settlement/preview', 'preview')->name('settlement.preview')->middleware(P::LeaveYearClose->middleware());
        Route::post('{year}/settlement/execute', 'execute')->name('settlement.execute')->middleware(P::LeaveYearClose->middleware());
        Route::get('{year}/settlement-runs', 'runs')->name('settlement-runs')->middleware(P::LeaveYearRead->middleware());
    });

    Route::controller(LeaveQuotaController::class)->group(function () {
        $balanceRead = P::LeaveQuotaRead->middleware(P::LeaveRead);
        Route::prefix('leave-quotas')->name('leave-quotas.')->group(function () use ($balanceRead) {
            Route::get('/', 'index')->name('index')->middleware(P::LeaveQuotaRead->middleware());
            Route::get('me', 'me')->name('me')->middleware(P::LeaveRead->middleware());
            Route::post('adjust', 'adjust')->name('adjust')->middleware(P::LeaveQuotaUpdate->middleware());
            Route::post('allocate/preview', 'allocate')->defaults('preview', true)->name('allocate.preview')->middleware(P::LeaveQuotaCreate->middleware());
            Route::post('allocate', 'allocate')->name('allocate')->middleware(P::LeaveQuotaCreate->middleware());
            Route::post('reconcile', 'reconcile')->name('reconcile')->middleware(P::LeaveQuotaUpdate->middleware());
            Route::get('{quota}', 'show')->name('show')->middleware($balanceRead);
            Route::get('{quota}/transactions', 'transactions')->name('transactions')->middleware(P::LeaveQuotaLog->middleware(P::LeaveRead));
        });
        Route::get('employees/{employee}/leave-quotas', 'employee')->name('employee.leave-quotas')->middleware($balanceRead);
        Route::get('leave-logs', 'logs')->name('leave-logs.index')->middleware(P::LeaveQuotaLog->middleware());
        Route::get('leave-allocation-runs', 'runs')->name('leave-allocation-runs.index')->middleware(P::LeaveQuotaRead->middleware());
        Route::prefix('leave-reports')->name('leave-reports.')->middleware(P::LeaveReportRead->middleware())->group(function () {
            Route::get('balances', 'index')->name('balances');
            Route::get('transactions', 'logs')->name('transactions');
            Route::get('usage', 'usage')->name('usage');
            Route::get('carry-forward', 'carryForward')->name('carry-forward');
        });

        Route::get('leaves/quotas', 'index')->name('leaves.quotas.index')->middleware(P::LeaveQuotaRead->middleware());
        Route::get('leaves/quotas/logs', 'logs')->name('leaves.quotas.logs.index')->middleware(P::LeaveQuotaLog->middleware());
    });

    Route::prefix('leaves/holidays')->name('leaves.holidays.')->controller(HolidayController::class)->group(function () {
        Route::get('/', 'index')->name('index')->middleware(P::HolidayRead->middleware());
        Route::post('/', 'store')->name('store')->middleware(P::HolidayCreate->middleware());
        Route::patch('{id}', 'update')->whereUuid('id')->name('update')->middleware(P::HolidayUpdate->middleware());
        Route::delete('{id}', 'destroy')->whereUuid('id')->name('destroy')->middleware(P::HolidayDelete->middleware());
    });
});
