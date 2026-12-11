<?php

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
    Route::get('user', [UserController::class, 'index'])->name('user.index')->middleware(['permission:users.user.index', 'permission:user_read']);
    Route::get('user/create', [UserController::class, 'create'])->name('user.create')->middleware(['permission:users.user.create', 'permission:user_read']);
    Route::post('user', [UserController::class, 'store'])->name('user.store')->middleware(['permission:users.user.store', 'permission:user_read']);
    Route::get('user/{user}', [UserController::class, 'show'])->name('user.show')->whereNumber('user')->middleware(['permission:users.user.show', 'permission:user_read']);
    Route::get('user/{user}/edit', [UserController::class, 'edit'])->name('user.edit')->whereNumber('user')->middleware(['permission:users.user.edit', 'permission:user_read']);
    Route::match(['PUT', 'PATCH'], 'user/{user}', [UserController::class, 'update'])->name('user.update')->whereNumber('user')->middleware(['permission:users.user.update', 'permission:user_read']);
    Route::delete('user/{user}', [UserController::class, 'destroy'])->name('user.destroy')->whereNumber('user')->middleware(['permission:users.user.destroy', 'permission:user_read']);
    Route::delete('user/{id}/force-delete', [UserController::class, 'forceDelete'])->name('user.forceDelete')->whereNumber('id')->middleware(['permission:users.user.force_delete', 'permission:user_read']);
    Route::post('user/assign-role', [UserController::class, 'assignRole'])->name('user.assignrole')->middleware(['permission:users.user.assignrole', 'permission:user_read']);
    Route::post('user/revoke-role', [UserController::class, 'revokeRole'])->name('user.revokerole')->middleware(['permission:users.user.revokerole', 'permission:user_read']);
    Route::get('roles', [RoleController::class, 'index'])->name('role.index')->middleware('permission:users.role.index');
    Route::get('role/create', [RoleController::class, 'create'])->name('role.create')->middleware('permission:users.role.create');
    Route::post('role/store', [RoleController::class, 'store'])->name('role.store')->middleware('permission:users.role.store');
    Route::get('role/{id}/{type}', [RoleController::class, 'edit'])->name('role.edit')->whereNumber('id')->middleware('permission:users.role.edit');
    Route::patch('role/{id}', [RoleController::class, 'update'])->name('role.update')->whereNumber('id')->middleware('permission:users.role.update');
    Route::post('role/fetchPermission', [RoleController::class, 'fetchPermission'])->name('role.fetchPermission')->middleware('permission:users.role.fetch_permission');
    Route::get('permissions', [PermissionController::class, 'index'])->name('permission.index')->middleware('permission:users.permission.index');
    Route::get('permission/create', [PermissionController::class, 'create'])->name('permission.create')->middleware('permission:users.permission.create');
    Route::post('permission/store', [PermissionController::class, 'store'])->name('permission.store')->middleware('permission:users.permission.store');
    Route::get('permission/{id}/edit', [PermissionController::class, 'edit'])->name('permission.edit')->whereNumber('id')->middleware('permission:users.permission.edit');
    Route::patch('permission/{id}', [PermissionController::class, 'update'])->name('permission.update')->whereNumber('id')->middleware('permission:users.permission.update');
    Route::get('profile', [EmployeePortalController::class, 'profile'])->name('profile')->middleware('permission:users.profile');
    Route::post('user-config/update', [EmployeePortalController::class, 'configUpdate'])->name('user.configUpdate')->middleware('permission:users.user.config_update');
    Route::post('user/change/password', [EmployeePortalController::class, 'changePassword'])->name('user.changePassword')->middleware('permission:users.user.change_password');
    Route::post('user/update-mail-password', [EmployeePortalController::class, 'changeMailPassword'])->name('user.changeMailPassword')->middleware('permission:users.user.change_mail_password');
});
