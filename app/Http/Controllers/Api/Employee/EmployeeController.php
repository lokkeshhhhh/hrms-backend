<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Employee\AdditionalWorkDetailRequest;
use App\Http\Requests\Employee\AddressDetailRequest;
use App\Http\Requests\Employee\BankingDetailRequest;
use App\Http\Requests\Employee\EmergencyDetailRequest;
use App\Http\Requests\Employee\JoiningConfirmationRequest;
use App\Http\Requests\Employee\PersonalDetailRequest;
use App\Http\Requests\Employee\SalaryDetailRequest;
use App\Http\Requests\Employee\WorkDetailRequest;
use App\Http\Requests\EmployeeRequest;
use App\Http\Requests\InitialEmployeeCreationRequest;
use App\Models\Employee;
use App\Services\Employee\EmployeeService;
use Illuminate\Http\Request;

final class EmployeeController extends ApiController
{
    public function __construct(private readonly EmployeeService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function create()
    {
        return $this->respond($this->service->create());
    }

    public function store(EmployeeRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    public function storeInitialData(InitialEmployeeCreationRequest $request)
    {
        return $this->respond($this->service->storeInitialData($request));
    }

    public function sendJoiningConfirmationEmail(JoiningConfirmationRequest $request)
    {
        return $this->respond($this->service->sendJoiningConfirmationEmail($request));
    }

    public function uploadDocumentsReferences($hashedID)
    {
        return $this->respond($this->service->uploadDocumentsReferences($hashedID));
    }

    public function storeDocumentsAndReferences(Request $request)
    {
        return $this->respond($this->service->storeDocumentsAndReferences($request));
    }

    public function fetchEmployeeDocumentRemarks(Request $request)
    {
        return $this->respond($this->service->fetchEmployeeDocumentRemarks($request));
    }

    public function uploadedDocuments(Request $request)
    {
        return $this->respond($this->service->uploadedDocuments($request));
    }

    public function toggleDocVerificationStatus(Request $request)
    {
        return $this->respond($this->service->toggleDocVerificationStatus($request));
    }

    public function hrDocumentUpload(Request $request)
    {
        return $this->respond($this->service->hrDocumentUpload($request));
    }

    public function hrAdditionalDocumentUpload(Request $request)
    {
        return $this->respond($this->service->hrAdditionalDocumentUpload($request));
    }

    public function markDocumentAsReceived(Request $request)
    {
        return $this->respond($this->service->markDocumentAsReceived($request));
    }

    public function references(Request $request)
    {
        return $this->respond($this->service->references($request));
    }

    public function updateReferenceVerification(Request $request)
    {
        return $this->respond($this->service->updateReferenceVerification($request));
    }

    public function resendExpiredLink(Request $request)
    {
        return $this->respond($this->service->resendExpiredLink($request));
    }

    public function resendForRejectedDocuments(Request $request)
    {
        return $this->respond($this->service->resendForRejectedDocuments($request));
    }

    public function view($id)
    {
        return $this->respond($this->service->view($id));
    }

    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    public function fetchActiveBifurcation(Request $request)
    {
        return $this->respond($this->service->fetchActiveBifurcation($request));
    }

    public function toggleStatus(Request $request, Employee $employee)
    {
        return $this->respond($this->service->toggleStatus($request, $employee));
    }

    public function pincode(Request $request)
    {
        return $this->respond($this->service->pincode($request));
    }

    public function updateProfile(Request $request)
    {
        return $this->respond($this->service->updateProfile($request));
    }

    public function destroyNew($id)
    {
        return $this->respond($this->service->destroyNew($id));
    }

    public function destroy($id)
    {
        return $this->respond($this->service->destroy($id));
    }

    public function printAssetPolicy($id)
    {
        return $this->respond($this->service->printAssetPolicy($id));
    }

    public function printAgreementV2($id)
    {
        return $this->respond($this->service->printAgreementV2($id));
    }

    public function printAppointmentLetter($id)
    {
        return $this->respond($this->service->printAppointmentLetter($id));
    }

    public function convertToEmployee(Request $request)
    {
        return $this->respond($this->service->convertToEmployee($request));
    }

    public function printConsent($id)
    {
        return $this->respond($this->service->printConsent($id));
    }

    public function printCertificate($id)
    {
        return $this->respond($this->service->printCertificate($id));
    }

    public function printDocumentConsent($id)
    {
        return $this->respond($this->service->printDocumentConsent($id));
    }

    public function printFnfSettlement($id)
    {
        return $this->respond($this->service->printFnfSettlement($id));
    }

    public function printExperienceLetter(Request $request)
    {
        return $this->respond($this->service->printExperienceLetter($request));
    }

    public function printRelievingLetter(Request $request)
    {
        return $this->respond($this->service->printRelievingLetter($request));
    }

    public function relievingLetter($id)
    {
        return $this->respond($this->service->relievingLetter($id));
    }

    public function printInternCertificate($id)
    {
        return $this->respond($this->service->printInternCertificate($id));
    }

    public function fetchSubDepartmentAndDesignation(Request $request)
    {
        return $this->respond($this->service->fetchSubDepartmentAndDesignation($request));
    }

    public function salaries(Request $request)
    {
        return $this->respond($this->service->salaries($request));
    }

    public function printAcknowledgementLetter($id)
    {
        return $this->respond($this->service->printAcknowledgementLetter($id));
    }

    public function printInternAcknowledgementLetter($id)
    {
        return $this->respond($this->service->printInternAcknowledgementLetter($id));
    }

    public function printExitInterview($id)
    {
        return $this->respond($this->service->printExitInterview($id));
    }

    public function wfhStatusUpdate(Request $request)
    {
        return $this->respond($this->service->wfhStatusUpdate($request));
    }

    public function finishDeboard(Request $request)
    {
        return $this->respond($this->service->finishDeboard($request));
    }

    public function resignationProcess(Request $request)
    {
        return $this->respond($this->service->resignationProcess($request));
    }

    public function revokeResignation(Request $request)
    {
        return $this->respond($this->service->revokeResignation($request));
    }

    public function updateResignationDetails(Request $request)
    {
        return $this->respond($this->service->updateResignationDetails($request));
    }

    public function generateEmailAddress(Request $request)
    {
        return $this->respond($this->service->generateEmailAddress($request));
    }

    public function createNewUser(Request $request, Employee $employee)
    {
        return $this->respond($this->service->createNewUser($request, $employee));
    }

    public function activateEmployee(Request $request, Employee $employee)
    {
        return $this->respond($this->service->activateEmployee($request, $employee));
    }

    public function hrReferenceAdd(Request $request, Employee $employee)
    {
        return $this->respond($this->service->hrReferenceAdd($request, $employee));
    }

    public function personalDetails(PersonalDetailRequest $request, Employee $employee)
    {
        return $this->respond($this->service->personalDetails($request, $employee));
    }

    public function emergencyDetails(EmergencyDetailRequest $request, Employee $employee)
    {
        return $this->respond($this->service->emergencyDetails($request, $employee));
    }

    public function addressDetails(AddressDetailRequest $request, Employee $employee)
    {
        return $this->respond($this->service->addressDetails($request, $employee));
    }

    public function workDetails(WorkDetailRequest $request, Employee $employee)
    {
        return $this->respond($this->service->workDetails($request, $employee));
    }

    public function additionalWorkDetails(AdditionalWorkDetailRequest $request, Employee $employee)
    {
        return $this->respond($this->service->additionalWorkDetails($request, $employee));
    }

    public function bankingDetails(BankingDetailRequest $request, Employee $employee)
    {
        return $this->respond($this->service->bankingDetails($request, $employee));
    }

    public function salaryDetails(SalaryDetailRequest $request, Employee $employee)
    {
        return $this->respond($this->service->salaryDetails($request, $employee));
    }

    public function extendNoticePeriod(Request $request, Employee $employee)
    {
        return $this->respond($this->service->extendNoticePeriod($request, $employee));
    }

    public function duesData(Employee $employee)
    {
        return $this->respond($this->service->duesData($employee));
    }

    public function completeFnf(Request $request, Employee $employee)
    {
        return $this->respond($this->service->completeFnf($request, $employee));
    }

    public function generateOfferLetter(Request $request)
    {
        return $this->respond($this->service->generateOfferLetter($request));
    }

    public function removeDocumentRecord(Request $request)
    {
        return $this->respond($this->service->removeDocumentRecord($request));
    }

    public function createMailAccount(Request $request, Employee $employee)
    {
        return $this->respond($this->service->createMailAccount($request, $employee));
    }
}
