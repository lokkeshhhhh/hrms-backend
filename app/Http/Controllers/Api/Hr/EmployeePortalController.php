<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Api\ApiController;
use App\Services\Hr\EmployeePortalService;
use App\Support\ApiPagination;
use App\Support\ApiPayload;
use Illuminate\Http\Request;

final class EmployeePortalController extends ApiController
{
    public function __construct(private readonly EmployeePortalService $service) {}

    public function profile()
    {
        return $this->respond($this->service->profile());
    }

    public function changeMailPassword(Request $request)
    {
        return $this->respond($this->service->changeMailPassword($request));
    }

    public function kpiReportView()
    {
        return $this->respond($this->service->kpiReportView());
    }

    public function badgeTermsAndConditions($id)
    {
        return $this->respond($this->service->badgeTermsAndConditions($id));
    }

    public function assignedBadges()
    {
        return $this->respond($this->service->assignedBadges());
    }

    public function viewNotice()
    {
        return $this->respond($this->service->viewNotice());
    }

    public function flagEarned()
    {
        return $this->respond($this->service->flagEarned());
    }

    public function salaryDisplay()
    {
        return $this->respond($this->service->salaryDisplay());
    }

    public function changePassword(Request $request)
    {
        return $this->respond($this->service->changePassword($request));
    }

    public function configUpdate(Request $request)
    {
        return $this->respond($this->service->configUpdate($request));
    }

    public function downloadSalaryPdf($id)
    {
        return $this->respond($this->service->downloadSalaryPdf($id));
    }

    public function printSalaryPdf($id)
    {
        return $this->respond($this->service->printSalaryPdf($id));
    }

    public function activityLog(Request $request)
    {
        return ApiPayload::paginated($this->service->activityLog($request->user()->id, ApiPagination::fromRequest($request)));
    }

    public function assignedAssets()
    {
        return $this->respond($this->service->assignedAssets());
    }

    public function markConsumed(Request $request)
    {
        return $this->respond($this->service->markConsumed($request));
    }

    public function contentNotices()
    {
        return $this->respond($this->service->contentNotices());
    }

    public function storeNoticeConsent(Request $request)
    {
        return $this->respond($this->service->storeNoticeConsent($request));
    }
}
