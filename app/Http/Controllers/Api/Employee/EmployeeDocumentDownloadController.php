<?php

namespace App\Http\Controllers\Api\Employee;

use App\Events\EmployeeDocumentAccessed;
use App\Http\Controllers\Controller;
use App\Models\EmployeeDocument;
use App\Support\PrivateMedia;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class EmployeeDocumentDownloadController extends Controller
{
    public function __invoke(EmployeeDocument $employeeDocument): StreamedResponse
    {
        $download = PrivateMedia::download('employee-documents/'.$employeeDocument->employee_id, $employeeDocument->document);
        EmployeeDocumentAccessed::dispatch($employeeDocument->employee, 'Employee document downloaded.');

        return $download;
    }
}
