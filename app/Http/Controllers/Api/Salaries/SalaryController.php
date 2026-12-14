<?php

namespace App\Http\Controllers\Api\Salaries;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\SalaryRequest;
use App\Services\Salaries\SalaryService;
use Illuminate\Http\Request;

final class SalaryController extends ApiController
{
    public function __construct(private readonly SalaryService $service) {}

    /**
     * Lists salary records with payroll period, employee, payment status, and bank filters.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads employees, payroll month, working days, and paid holidays for a new salary record.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Loads an employee's payroll inputs for the selected cycle.
     */
    public function fetchRecords(Request $request)
    {
        return $this->respond($this->service->fetchRecords($request));
    }

    /**
     * Creates salary records for the selected payroll cycle.
     */
    public function store(SalaryRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Saves the calculated salaries for the selected payroll month and employees.
     */
    public function storeMonthlysalary(Request $request)
    {
        return $this->respond($this->service->storeMonthlysalary($request));
    }

    /**
     * Returns details for the selected salary record.
     */
    public function view($id)
    {
        return $this->respond($this->service->view($id));
    }

    /**
     * Loads the salary record for editing.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Updates the saved salary record.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Removes the selected salary record.
     */
    public function destroy(Request $request)
    {
        return $this->respond($this->service->destroy($request));
    }

    /**
     * Changes the status of the selected salary record.
     */
    public function toggleStatus(Request $request)
    {
        return $this->respond($this->service->toggleStatus($request));
    }

    /**
     * Filters salary records by the selected employee and payroll period.
     */
    public function filter(Request $request)
    {
        return $this->respond($this->service->filter($request));
    }

    /**
     * Renders the selected employee salary slip as a PDF.
     */
    public function print($id)
    {
        return $this->respond($this->service->print($id));
    }

    /**
     * Builds the current view of employee salary retention deductions.
     */
    public function retentionReport()
    {
        return $this->respond($this->service->retentionReport());
    }

    /**
     * Loads the employee's retention deductions for the requested period.
     */
    public function fetchRetentions(Request $request)
    {
        return $this->respond($this->service->fetchRetentions($request));
    }

    /**
     * Exports salary records using the selected employee and date filters.
     */
    public function downloadReport(Request $request)
    {
        return $this->respond($this->service->downloadReport($request));
    }

    /**
     * Loads the employee and period options used for historical salary entry.
     */
    public function oldSalaryCreate()
    {
        return $this->respond($this->service->oldSalaryCreate());
    }

    /**
     * Builds the retention report for the selected April-to-March financial year.
     */
    public function filterRetentionReport(Request $request)
    {
        return $this->respond($this->service->filterRetentionReport($request));
    }

    /**
     * Lists recorded payments for the selected salary with bank and employee information.
     */
    public function fetchSalaryPayments(Request $request)
    {
        return $this->respond($this->service->fetchSalaryPayments($request));
    }

    /**
     * Removes a salary payment and reconciles the salary's payment state.
     */
    public function deleteSalaryPayment($id)
    {
        return $this->respond($this->service->deleteSalaryPayment($id));
    }

    /**
     * Exports the approved salaries selected for bank payment.
     */
    public function bankSheetExport(Request $request)
    {
        return $this->respond($this->service->bankSheetExport($request));
    }
}
