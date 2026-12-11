<?php

namespace App\Http\Controllers\Api\Salaries;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\SalaryRequest;
use App\Services\Salaries\SalaryService;
use Illuminate\Http\Request;

final class SalaryController extends ApiController
{
    public function __construct(private readonly SalaryService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function create()
    {
        return $this->respond($this->service->create());
    }

    public function fetchRecords(Request $request)
    {
        return $this->respond($this->service->fetchRecords($request));
    }

    public function store(SalaryRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    public function storeMonthlysalary(Request $request)
    {
        return $this->respond($this->service->storeMonthlysalary($request));
    }

    public function view($id)
    {
        return $this->respond($this->service->view($id));
    }

    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    public function destroy(Request $request)
    {
        return $this->respond($this->service->destroy($request));
    }

    public function toggleStatus(Request $request)
    {
        return $this->respond($this->service->toggleStatus($request));
    }

    public function filter(Request $request)
    {
        return $this->respond($this->service->filter($request));
    }

    public function print($id)
    {
        return $this->respond($this->service->print($id));
    }

    public function retentionReport()
    {
        return $this->respond($this->service->retentionReport());
    }

    public function fetchRetentions(Request $request)
    {
        return $this->respond($this->service->fetchRetentions($request));
    }

    public function downloadReport(Request $request)
    {
        return $this->respond($this->service->downloadReport($request));
    }

    public function oldSalaryCreate()
    {
        return $this->respond($this->service->oldSalaryCreate());
    }

    public function filterRetentionReport(Request $request)
    {
        return $this->respond($this->service->filterRetentionReport($request));
    }

    public function fetchSalaryPayments(Request $request)
    {
        return $this->respond($this->service->fetchSalaryPayments($request));
    }

    public function deleteSalaryPayment($id)
    {
        return $this->respond($this->service->deleteSalaryPayment($id));
    }

    public function bankSheetExport(Request $request)
    {
        return $this->respond($this->service->bankSheetExport($request));
    }
}
