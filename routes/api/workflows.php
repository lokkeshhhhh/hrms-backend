<?php

use App\Enums\Permission;
use App\Http\Controllers\Api\Employee\WorkflowController;
use App\Http\Middleware\FormatApiResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('workflows')->middleware([FormatApiResponse::class, 'auth:sanctum', 'active.user'])
    ->controller(WorkflowController::class)->group(function () {
        Route::get('/', 'index')->middleware(Permission::WorkflowManage->middleware());
        Route::post('/', 'store')->middleware(Permission::WorkflowManage->middleware());
        Route::get('options', 'options')->middleware(Permission::WorkflowManage->middleware());
        Route::post('validate', 'validateDefinition')->middleware(Permission::WorkflowManage->middleware());
        Route::get('{workflow}', 'show')->whereUuid('workflow')->middleware(Permission::WorkflowManage->middleware());
        Route::put('{workflow}/draft', 'saveDraft')->whereUuid('workflow')->middleware(Permission::WorkflowManage->middleware());
        Route::post('{workflow}/publish', 'publish')->whereUuid('workflow')->middleware(Permission::WorkflowPublish->middleware());
        Route::put('{workflow}/enabled', 'toggle')->whereUuid('workflow')->middleware(Permission::WorkflowPublish->middleware());
        Route::delete('{workflow}', 'destroy')->whereUuid('workflow')->middleware(Permission::WorkflowPublish->middleware());
        Route::get('{workflow}/versions', 'versions')->whereUuid('workflow')->middleware(Permission::WorkflowManage->middleware());
        Route::get('tasks', 'tasks')->middleware(Permission::WorkflowResolve->middleware());
        Route::get('executions', 'executions')->middleware(Permission::WorkflowManage->middleware());
        Route::get('executions/{workflowInstance}', 'execution')->whereUuid('workflowInstance')->middleware(Permission::WorkflowManage->middleware());
        Route::post('executions/{workflowInstance}/control', 'control')->whereUuid('workflowInstance')->middleware(Permission::WorkflowPublish->middleware());
        Route::post('executions/{workflowInstance}/steps/{workflowStepInstance}/resolution', 'resolve')
            ->whereUuid(['workflowInstance', 'workflowStepInstance'])->middleware(Permission::WorkflowResolve->middleware());
    });
