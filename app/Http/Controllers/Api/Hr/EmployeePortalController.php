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

    /**
     * Loads the signed-in employee's self-service profile.
     */
    public function profile()
    {
        return $this->respond($this->service->profile());
    }

    /**
     * Updates the signed-in employee's work mailbox password through the mailbox provider.
     */
    public function changeMailPassword(Request $request)
    {
        return $this->respond($this->service->changeMailPassword($request));
    }

    /**
     * Loads the signed-in employee's KPI report.
     */
    public function kpiReportView()
    {
        return $this->respond($this->service->kpiReportView());
    }

    /**
     * Returns the terms for the selected employee badge.
     */
    public function badgeTermsAndConditions($id)
    {
        return $this->respond($this->service->badgeTermsAndConditions($id));
    }

    /**
     * Lists badges awarded to the signed-in employee.
     */
    public function assignedBadges()
    {
        return $this->respond($this->service->assignedBadges());
    }

    /**
     * Returns notices available to the signed-in employee.
     */
    public function viewNotice()
    {
        return $this->respond($this->service->viewNotice());
    }

    /**
     * Lists flags recorded for the signed-in employee.
     */
    public function flagEarned()
    {
        return $this->respond($this->service->flagEarned());
    }

    /**
     * Returns the employee's salary history for self-service.
     */
    public function salaryDisplay()
    {
        return $this->respond($this->service->salaryDisplay());
    }

    /**
     * Checks the current password and confirmation before updating it and invalidating the web session.
     */
    public function changePassword(Request $request)
    {
        return $this->respond($this->service->changePassword($request));
    }

    /**
     * Updates the signed-in employee's self-service settings.
     */
    public function configUpdate(Request $request)
    {
        return $this->respond($this->service->configUpdate($request));
    }

    /**
     * Downloads the selected salary slip accessible to the signed-in employee.
     */
    public function downloadSalaryPdf($id)
    {
        return $this->respond($this->service->downloadSalaryPdf($id));
    }

    /**
     * Renders the selected salary slip for printing.
     */
    public function printSalaryPdf($id)
    {
        return $this->respond($this->service->printSalaryPdf($id));
    }

    /**
     * Returns activity history for the signed-in employee.
     */
    public function activityLog(Request $request)
    {
        return ApiPayload::paginated($this->service->activityLog($request->user()->id, ApiPagination::fromRequest($request)));
    }

    /**
     * Lists assets assigned to the signed-in employee.
     */
    public function assignedAssets()
    {
        return $this->respond($this->service->assignedAssets());
    }

    /**
     * Records consumption of an eligible asset assigned to the employee.
     */
    public function markConsumed(Request $request)
    {
        return $this->respond($this->service->markConsumed($request));
    }

    /**
     * Lists required notices for the employee's audience that still need acknowledgment.
     */
    public function contentNotices()
    {
        return $this->respond($this->service->contentNotices());
    }

    /**
     * Records the employee's acknowledgment of a notice.
     */
    public function storeNoticeConsent(Request $request)
    {
        return $this->respond($this->service->storeNoticeConsent($request));
    }
}
