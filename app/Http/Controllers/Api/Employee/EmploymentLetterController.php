<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Employee\Letter\ExperienceLetterRequest;
use App\Http\Requests\Employee\Letter\OfferLetterRequest;
use App\Http\Requests\Employee\Letter\RelievingLetterRequest;
use App\Services\Employee\EmploymentLetterService;

final class EmploymentLetterController extends ApiController
{
    public function __construct(private readonly EmploymentLetterService $service) {}

    /**
     * Renders the asset policy PDF for the employee's assigned equipment.
     */
    public function printAssetPolicy(int $id)
    {
        return $this->respond($this->service->printAssetPolicy($id));
    }

    /**
     * Renders the employment or internship agreement for the selected employee.
     */
    public function printAgreementV2(int $id)
    {
        return $this->respond($this->service->printAgreementV2($id));
    }

    /**
     * Renders the appointment letter using the employee's formal appointment details.
     */
    public function printAppointmentLetter(int $id)
    {
        return $this->respond($this->service->printAppointmentLetter($id));
    }

    /**
     * Renders the exit settlement consent form for the selected employee.
     */
    public function printConsent(int $id)
    {
        return $this->respond($this->service->printConsent($id));
    }

    /**
     * Renders the detailed internship certificate with the employee's recorded service dates.
     */
    public function printCertificate(int $id)
    {
        return $this->respond($this->service->printCertificate($id));
    }

    /**
     * Renders the employee's document consent form for offboarding.
     */
    public function printDocumentConsent(int $id)
    {
        return $this->respond($this->service->printDocumentConsent($id));
    }

    /**
     * Renders the full-and-final settlement statement for the selected employee.
     */
    public function printFnfSettlement(int $id)
    {
        return $this->respond($this->service->printFnfSettlement($id));
    }

    /**
     * Renders the relieving letter using the employee's recorded exit type and dates.
     */
    public function relievingLetter(int $id)
    {
        return $this->respond($this->service->relievingLetter($id));
    }

    /**
     * Renders the short internship certificate for the selected employee.
     */
    public function printInternCertificate(int $id)
    {
        return $this->respond($this->service->printInternCertificate($id));
    }

    /**
     * Renders the employee exit acknowledgement with applicable project details.
     */
    public function printAcknowledgementLetter(int $id)
    {
        return $this->respond($this->service->printAcknowledgementLetter($id));
    }

    /**
     * Renders the internship acknowledgement with the intern's recorded dates and projects.
     */
    public function printInternAcknowledgementLetter(int $id)
    {
        return $this->respond($this->service->printInternAcknowledgementLetter($id));
    }

    /**
     * Renders a blank exit questionnaire populated with the employee's identifying details.
     */
    public function printExitInterview(int $id)
    {
        return $this->respond($this->service->printExitInterview($id));
    }

    /**
     * Renders an experience letter for the selected employee and supplied template option.
     */
    public function printExperienceLetter(ExperienceLetterRequest $request)
    {
        return $this->respond($this->service->printExperienceLetter($request->validated('id'), $request->validated('type')));
    }

    /**
     * Renders a relieving letter from the separation details supplied to the letter action.
     */
    public function printRelievingLetter(RelievingLetterRequest $request)
    {
        return $this->respond($this->service->printRelievingLetter($request->validated('id'), $request->validated('type')));
    }

    /**
     * Renders an employment offer from the selected candidate's pay, role, and joining terms.
     */
    public function generateOfferLetter(OfferLetterRequest $request)
    {
        return $this->respond($this->service->generateOfferLetter(
            $request->validated('id'),
            $request->validated('offer_letter_date'),
            $request->validated('internship_duration_months'),
        ));
    }
}
