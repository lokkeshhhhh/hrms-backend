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

    public function printAssetPolicy(int $id)
    {
        return $this->respond($this->service->printAssetPolicy($id));
    }

    public function printAgreementV2(int $id)
    {
        return $this->respond($this->service->printAgreementV2($id));
    }

    public function printAppointmentLetter(int $id)
    {
        return $this->respond($this->service->printAppointmentLetter($id));
    }

    public function printConsent(int $id)
    {
        return $this->respond($this->service->printConsent($id));
    }

    public function printCertificate(int $id)
    {
        return $this->respond($this->service->printCertificate($id));
    }

    public function printDocumentConsent(int $id)
    {
        return $this->respond($this->service->printDocumentConsent($id));
    }

    public function printFnfSettlement(int $id)
    {
        return $this->respond($this->service->printFnfSettlement($id));
    }

    public function relievingLetter(int $id)
    {
        return $this->respond($this->service->relievingLetter($id));
    }

    public function printInternCertificate(int $id)
    {
        return $this->respond($this->service->printInternCertificate($id));
    }

    public function printAcknowledgementLetter(int $id)
    {
        return $this->respond($this->service->printAcknowledgementLetter($id));
    }

    public function printInternAcknowledgementLetter(int $id)
    {
        return $this->respond($this->service->printInternAcknowledgementLetter($id));
    }

    public function printExitInterview(int $id)
    {
        return $this->respond($this->service->printExitInterview($id));
    }

    public function printExperienceLetter(ExperienceLetterRequest $request)
    {
        return $this->respond($this->service->printExperienceLetter($request->validated('id'), $request->validated('type')));
    }

    public function printRelievingLetter(RelievingLetterRequest $request)
    {
        return $this->respond($this->service->printRelievingLetter($request->validated('id'), $request->validated('type')));
    }

    public function generateOfferLetter(OfferLetterRequest $request)
    {
        return $this->respond($this->service->generateOfferLetter(
            $request->validated('id'),
            $request->validated('offer_letter_date'),
            $request->validated('internship_duration_months'),
        ));
    }
}
