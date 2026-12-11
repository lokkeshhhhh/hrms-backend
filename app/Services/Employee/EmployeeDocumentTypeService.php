<?php

// * USE "./vendor/bin/pint app/Http/Controllers/EmployeeDocumentTypeController.php" for formatting. Always format before committing.

namespace App\Services\Employee;

use App\Http\Requests\EmployeeDocumentTypeRequest;
use App\Models\EmployeeDocumentType;
use Illuminate\Http\Request;

class EmployeeDocumentTypeService
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $employeeDocumentTypes = EmployeeDocumentType::latest('name')->oldest('status')->get();

        return compact('employeeDocumentTypes');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(EmployeeDocumentTypeRequest $request)
    {
        $employeeDocumentType = $this->createOrUpdate(new EmployeeDocumentType, $request);

        return response()->json(['employee_document_type' => $employeeDocumentType, 'message' => 'Document type added successfully.'], 201);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(EmployeeDocumentTypeRequest $request, EmployeeDocumentType $employeeDocumentType)
    {
        $this->createOrUpdate($employeeDocumentType, $request);

        return response()->json(['message' => 'Record updated successfully.']);
    }

    /**
     * Update the specified resource's status property.
     */
    public function toggleStatus(Request $request, EmployeeDocumentType $employeeDocumentType)
    {
        $employeeDocumentType->status = $request->status;
        $employeeDocumentType->save();

        return response()->json(['message' => 'Status updated successfully.']);
    }

    private function createOrUpdate(EmployeeDocumentType $employeeDocumentType, Request $request)
    {
        $employeeDocumentType->name = ucwords($request->name);
        $employeeDocumentType->description = $request->description;
        $employeeDocumentType->is_physically_receivable = $request->is_physically_receivable ?? false;
        $employeeDocumentType->save();

        return $employeeDocumentType;
    }
}
