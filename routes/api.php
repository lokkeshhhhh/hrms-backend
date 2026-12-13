<?php

use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json(['status' => 'ok']);
});

require __DIR__.'/api/users.php';
require __DIR__.'/api/employee.php';
require __DIR__.'/api/attendance.php';
require __DIR__.'/api/timelogs.php';
require __DIR__.'/api/leaves.php';
require __DIR__.'/api/salaries.php';
require __DIR__.'/api/assets.php';
require __DIR__.'/api/project.php';
require __DIR__.'/api/recruitment.php';
require __DIR__.'/api/hr.php';
require __DIR__.'/api/storage.php';
require __DIR__.'/api/employee-cards.php';
require __DIR__.'/api/workflows.php';
