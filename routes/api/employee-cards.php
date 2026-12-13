<?php

use App\Enums\Permission;
use App\Http\Controllers\Api\Employee\EmployeeCardController;
use App\Http\Middleware\FormatApiResponse;
use Illuminate\Support\Facades\Route;

Route::get('employee-card-verification/{employee}', [EmployeeCardController::class, 'verify'])
    ->whereUuid('employee')->middleware(['signed:relative', 'throttle:20,1'])->name('employees.card.verify');

Route::prefix('employees')->middleware([FormatApiResponse::class, 'auth:sanctum', 'active.user'])
    ->controller(EmployeeCardController::class)->group(function () {
        Route::get('settings/id-card', 'template')->middleware(Permission::EmployeePolicyManage->middleware());
        Route::put('settings/id-card', 'configure')->middleware(Permission::EmployeePolicyManage->middleware());
        Route::post('settings/id-card/logo', 'logo')->middleware(Permission::EmployeePolicyManage->middleware());
        Route::get('{employee}/id-card', 'preview')->whereUuid('employee')->middleware(Permission::EmployeeCardView->middleware());
        Route::get('{employee}/id-card/pdf', 'pdf')->whereUuid('employee')->middleware(Permission::EmployeeCardView->middleware());
        Route::get('me/id-card', 'ownPreview')->middleware(Permission::EmployeeOwnProfileView->middleware());
        Route::get('me/id-card/pdf', 'ownPdf')->middleware(Permission::EmployeeOwnProfileView->middleware());
        Route::get('{employee}/profile/photo', 'photo')->whereUuid('employee')->name('employee.profile.photo')->middleware([
            Permission::EmployeeProfileView->middleware(), Permission::EmployeeDirectoryAccess->middleware(),
        ]);
        Route::get('me/profile/photo', 'ownPhoto')->middleware(Permission::EmployeeOwnProfileView->middleware());
    });
