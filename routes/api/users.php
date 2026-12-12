<?php

use App\Enums\Permission;
use App\Http\Controllers\Api\Hr\EmployeePortalController;
use App\Http\Controllers\Api\Users\AuthenticationController;
use App\Http\Controllers\Api\Users\PermissionController;
use App\Http\Controllers\Api\Users\RoleController;
use App\Http\Controllers\Api\Users\UserController;
use Illuminate\Support\Facades\Route;

Route::post('auth/login', [AuthenticationController::class, 'login'])->middleware('throttle:10,1')->name('auth.login');

Route::middleware(['auth:sanctum', 'active.user'])->group(function () {
    Route::get('auth/me', [AuthenticationController::class, 'me'])->name('auth.me');
    Route::post('auth/logout', [AuthenticationController::class, 'logout'])->name('auth.logout');
    Route::get('user', [UserController::class, 'index'])->name('user.index')->middleware([Permission::UsersUserIndex->middleware(), Permission::UserRead->middleware()]);
    Route::get('user/create', [UserController::class, 'create'])->name('user.create')->middleware([Permission::UsersUserCreate->middleware(), Permission::UserRead->middleware()]);
    Route::post('user', [UserController::class, 'store'])->name('user.store')->middleware([Permission::UsersUserStore->middleware(), Permission::UserRead->middleware()]);
    Route::get('user/{user}', [UserController::class, 'show'])->name('user.show')->whereNumber('user')->middleware([Permission::UsersUserShow->middleware(), Permission::UserRead->middleware()]);
    Route::get('user/{user}/edit', [UserController::class, 'edit'])->name('user.edit')->whereNumber('user')->middleware([Permission::UsersUserEdit->middleware(), Permission::UserRead->middleware()]);
    Route::match(['PUT', 'PATCH'], 'user/{user}', [UserController::class, 'update'])->name('user.update')->whereNumber('user')->middleware([Permission::UsersUserUpdate->middleware(), Permission::UserRead->middleware()]);
    Route::delete('user/{user}', [UserController::class, 'destroy'])->name('user.destroy')->whereNumber('user')->middleware([Permission::UsersUserDestroy->middleware(), Permission::UserRead->middleware()]);
    Route::delete('user/{id}/force-delete', [UserController::class, 'forceDelete'])->name('user.forceDelete')->whereNumber('id')->middleware([Permission::UsersUserForceDelete->middleware(), Permission::UserRead->middleware()]);
    Route::post('user/assign-role', [UserController::class, 'assignRole'])->name('user.assignrole')->middleware([Permission::UsersUserAssignrole->middleware(), Permission::UserRead->middleware()]);
    Route::post('user/revoke-role', [UserController::class, 'revokeRole'])->name('user.revokerole')->middleware([Permission::UsersUserRevokerole->middleware(), Permission::UserRead->middleware()]);
    Route::get('roles', [RoleController::class, 'index'])->name('role.index')->middleware(Permission::UsersRoleIndex->middleware());
    Route::get('role/create', [RoleController::class, 'create'])->name('role.create')->middleware(Permission::UsersRoleCreate->middleware());
    Route::post('role/store', [RoleController::class, 'store'])->name('role.store')->middleware(Permission::UsersRoleStore->middleware());
    Route::get('role/{id}/{type}', [RoleController::class, 'edit'])->name('role.edit')->whereNumber('id')->middleware(Permission::UsersRoleEdit->middleware());
    Route::patch('role/{id}', [RoleController::class, 'update'])->name('role.update')->whereNumber('id')->middleware(Permission::UsersRoleUpdate->middleware());
    Route::post('role/fetchPermission', [RoleController::class, 'fetchPermission'])->name('role.fetchPermission')->middleware(Permission::UsersRoleFetchPermission->middleware());
    Route::get('permissions', [PermissionController::class, 'index'])->name('permission.index')->middleware(Permission::UsersPermissionIndex->middleware());
    Route::get('permission/create', [PermissionController::class, 'create'])->name('permission.create')->middleware(Permission::UsersPermissionCreate->middleware());
    Route::post('permission/store', [PermissionController::class, 'store'])->name('permission.store')->middleware(Permission::UsersPermissionStore->middleware());
    Route::get('permission/{id}/edit', [PermissionController::class, 'edit'])->name('permission.edit')->whereNumber('id')->middleware(Permission::UsersPermissionEdit->middleware());
    Route::patch('permission/{id}', [PermissionController::class, 'update'])->name('permission.update')->whereNumber('id')->middleware(Permission::UsersPermissionUpdate->middleware());
    Route::get('profile', [EmployeePortalController::class, 'profile'])->name('profile')->middleware(Permission::UsersProfile->middleware());
    Route::post('user-config/update', [EmployeePortalController::class, 'configUpdate'])->name('user.configUpdate')->middleware(Permission::UsersUserConfigUpdate->middleware());
    Route::post('user/change/password', [EmployeePortalController::class, 'changePassword'])->name('user.changePassword')->middleware(Permission::UsersUserChangePassword->middleware());
    Route::post('user/update-mail-password', [EmployeePortalController::class, 'changeMailPassword'])->name('user.changeMailPassword')->middleware(Permission::UsersUserChangeMailPassword->middleware());
});
