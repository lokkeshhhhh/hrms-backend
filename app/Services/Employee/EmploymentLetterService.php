<?php

namespace App\Services\Employee;

use App\Enums\Employee\EmploymentType;
use App\Enums\Employee\ExitType;
use App\Events\EmployeeDocumentAccessed;
use App\Models\Asset;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\ProjectEmployee;
use App\Models\SalaryBifurcation;
use App\Support\ApiPayload;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Str;

final class EmploymentLetterService
{
    /**
     * Renders the asset policy PDF for the employee's assigned equipment.
     */
    public function printAssetPolicy($id)
    {
        $employee = Employee::where('id', $id)->first();
        if ($employee) {
            $assets = Asset::where('is_recovered', '0')->where('employee_id', $employee->id)->get();
            $latestAsset = Asset::where('is_recovered', '0')->where('employee_id', $employee->id)->latest()->first();
            if ($latestAsset) {
                $issueDate = Carbon::parse($latestAsset->updated_at)->format('d F Y');
            } else {
                $issueDate = Carbon::today()->format('d F Y');
            }
            $pdf = Pdf::loadView('backend.onBoardingDoc.assetPolicy', compact('assets', 'employee', 'issueDate'));
            $filename = 'Asset_Policy-'.Str::slug($employee->fullName, '_').'-'.$employee->uuid.'.pdf';

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again');
        }
    }

    /**
     * Renders the employment or internship agreement for the selected employee.
     */
    public function printAgreementV2($id)
    {
        $employee = Employee::where('id', $id)->first();
        if ($employee) {
            $employmentLabel = match (true) {
                $employee->isIntern() => 'INTERN',
                $employee->employment_type !== EmploymentType::FTE => $employee->employment_type->label(),
                default => 'FULL-TIME EMPLOYEE',
            };
            $employee->agreement_date = now()->format('d F, Y');
            if (! $employee->isIntern()) {
                $view = 'backend.onBoardingDoc.employeeAgreementV2';
                $filename = 'Employee_Agreement-'.Str::slug($employee->fullName, '_').'-'.$employee->uuid.'.pdf';
            } else {
                $view = 'backend.onBoardingDoc.internAgreementV2';
                $filename = 'Intern_Agreement-'.Str::slug($employee->fullName, '_').'-'.$employee->uuid.'.pdf';
            }
            $pdf = Pdf::loadView($view, compact('employee', 'employmentLabel'));
            EmployeeDocumentAccessed::dispatch($employee, 'Agreement V2 document accessed.');

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again');
        }
    }

    /**
     * Renders the appointment letter using the employee's formal appointment details.
     */
    public function printAppointmentLetter($id)
    {
        $employee = Employee::where('id', $id)->first();
        abort_unless($employee, 404, 'Employee not found.');
        $appointmentDate = Carbon::parse($employee->appointment_date)->format('d F Y');
        $employeeName = $employee->fullName;
        $hrDesignation = (int) config('variable.hr_designation');
        $hr = $hrDesignation > 0 ? Employee::where('designation_id', $hrDesignation)->latest()->first() : null;
        $hrManager = $hr ? $hr->fullName : config('variable.hr_name');
        $salaryBifurcation = SalaryBifurcation::where('employee_id', $employee->id)->where('valid_to', '=', null)->first();
        if ($salaryBifurcation) {
            $fixedSalary = $salaryBifurcation->ctc ?? $employee->ctc ?? $employee->basic_salary * 12;
            $pdf = Pdf::loadView('backend.onBoardingDoc.appointmentLetter', compact('employee', 'appointmentDate', 'employeeName', 'hrManager', 'salaryBifurcation', 'fixedSalary'));
            $filename = 'Appointment_Letter-'.Str::slug($employee->fullName, '_').'-'.$employee->uuid.'.pdf';
            EmployeeDocumentAccessed::dispatch($employee, 'Job Appointment letter accessed.');

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', "Salary Bifurcation Doesn't Exists. Please Create And Try Again.");
        }
    }

    /**
     * Renders the exit settlement consent form for the selected employee.
     */
    public function printConsent($id)
    {
        $employee = Employee::where('id', $id)->first();
        if ($employee) {
            $pdf = Pdf::loadView('backend.deboardingDoc.consent', compact('employee'));
            $filename = 'Consent_Letter-'.Str::slug($employee->fullName, '_').'-'.$employee->uuid.'.pdf';

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    /**
     * Renders the detailed internship certificate with the employee's recorded service dates.
     */
    public function printCertificate($id)
    {
        $employee = Employee::where('id', $id)->first();
        if ($employee) {
            $designationName = $this->hrDesignationName();
            $pdf = Pdf::loadView('backend.deboardingDoc.internCertificate', compact('employee', 'designationName'));
            $filename = 'Internship_Certificate-'.Str::slug($employee->fullName, '_').'-'.$employee->uuid.'.pdf';

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    /**
     * Renders the employee's document consent form for offboarding.
     */
    public function printDocumentConsent($id)
    {
        $employee = Employee::where('id', $id)->first();
        if ($employee) {
            $pdf = Pdf::loadView('backend.deboardingDoc.documentConsent', compact('employee'));
            $filename = 'Document_Consent-'.Str::slug($employee->fullName, '_').'-'.$employee->uuid.'.pdf';

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    /**
     * Renders the full-and-final settlement statement for the selected employee.
     */
    public function printFnfSettlement($id)
    {
        $employee = Employee::where('id', $id)->first();
        if ($employee) {
            $designationName = $this->hrDesignationName();
            $pdf = Pdf::loadView('backend.deboardingDoc.fnfSettlement', compact('employee', 'designationName'));
            $filename = 'FNF_Settlement-'.Str::slug($employee->fullName, '_').'-'.$employee->uuid.'.pdf';
            EmployeeDocumentAccessed::dispatch($employee, 'FnF Settlement letter accessed.');

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    /**
     * Renders an experience letter for the selected employee and supplied template option.
     */
    public function printExperienceLetter(int $id, string $character)
    {
        $employee = Employee::where('id', $id)->first();
        if ($employee) {
            $designationName = $this->hrDesignationName();
            $pdf = Pdf::loadView('backend.deboardingDoc.experienceLetter', compact('employee', 'character', 'designationName'));
            $filename = 'Experience_Letter-'.Str::slug($employee->fullName, '_').'-'.$employee->uuid.'.pdf';
            EmployeeDocumentAccessed::dispatch($employee, 'Experience letter accessed.');

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    /**
     * Renders a relieving letter from the separation details supplied to the letter action.
     */
    public function printRelievingLetter(int $id, int $type)
    {
        $employee = Employee::where('id', $id)->first();
        $resignationDate = $employee->resignation_date ?? date('Y-m-d');
        $noticePeriodType = $employee->opted_for_buyout ?? 0;
        // TODO: Update for cases where someone is released "Immediately"
        if ($employee) {
            $designationName = $this->hrDesignationName();
            $pdf = Pdf::loadView('backend.deboardingDoc.relievingLetter', compact('employee', 'resignationDate', 'noticePeriodType', 'type', 'designationName'));
            $filename = 'Relieving_Letter-'.Str::slug($employee->fullName, '_').'-'.$employee->uuid.'.pdf';
            EmployeeDocumentAccessed::dispatch($employee, 'Relieving letter accessed.');

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    /**
     * Renders the relieving letter using the employee's recorded exit type and dates.
     */
    public function relievingLetter($id)
    {
        try {
            /** @var Employee|null */
            $employee = Employee::where('id', $id)->selectEmployeeFields(['id', 'fname', 'mname', 'lname', 'employee_id', 'joining_date', 'exit_type', 'resignation_date', 'last_working_date', 'designation_id', 'opted_for_buyout'])->first();
            abort_if(is_null($employee), 404, 'Employee not found.');
            $employee->load('designation:id,name');
            $type = ($employee->exit_type ?? ExitType::Resignation)->value;
            $noticePeriodType = $employee->opted_for_buyout;
            $designationName = $this->hrDesignationName();
            $pdf = Pdf::loadView('backend.deboardingDoc.relievingLetter', compact('employee', 'designationName', 'type', 'noticePeriodType'));
            $filename = 'Relieving_Letter-'.Str::slug($employee->fullName, '_').'-'.$employee->uuid.'.pdf';
            EmployeeDocumentAccessed::dispatch($employee, 'Relieving letter accessed.');

            return $pdf->stream($filename);
        } catch (\Throwable $th) {
            return ApiPayload::exception($th);
        }
    }

    /**
     * Renders the short internship certificate for the selected employee.
     */
    public function printInternCertificate($id)
    {
        $employee = Employee::where('id', $id)->first();
        if ($employee) {
            $pdf = Pdf::loadView('backend.deboardingDoc.certificate', compact('employee'))->setPaper('a4', 'landscape');
            $filename = 'Certificate-'.Str::slug($employee->fullName, '_').'-'.$employee->uuid.'.pdf';

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    /**
     * Renders the employee exit acknowledgement with applicable project details.
     */
    public function printAcknowledgementLetter($id)
    {
        $employee = Employee::where('id', $id)->first();
        if ($employee) {
            $allProjects = ProjectEmployee::where('employee_id', $employee->id)->with('project')->get();
            $projects = $allProjects->pluck('project')->where('status', '1')->where('is_completed', '0');
            $pdf = Pdf::loadView('backend.deboardingDoc.acknowledgementLetter', compact('employee', 'projects'));
            $filename = 'Acknowledgement_Letter-'.Str::slug($employee->fullName, '_').'-'.$employee->uuid.'.pdf';

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    /**
     * Renders the internship acknowledgement with the intern's recorded dates and projects.
     */
    public function printInternAcknowledgementLetter($id)
    {
        $employee = Employee::where('id', $id)->first();
        if ($employee) {
            $allProjects = ProjectEmployee::where('employee_id', $employee->id)->with('project')->get();
            $projects = $allProjects->pluck('project')->where('status', '1')->where('is_completed', '0');
            $pdf = Pdf::loadView('backend.deboardingDoc.internAcknowledgementLetter', compact('employee', 'projects'));
            $filename = 'Intern_Acknowledgement_Letter-'.Str::slug($employee->fullName, '_').'-'.$employee->uuid.'.pdf';

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    /**
     * Renders a blank exit questionnaire populated with the employee's identifying details.
     */
    public function printExitInterview($id)
    {
        $employee = Employee::where('id', $id)->first();
        if ($employee) {
            $pdf = Pdf::loadView('backend.deboardingDoc.exitInterview', compact('employee'));
            $filename = 'Exit_Interview-'.Str::slug($employee->fullName, '_').'-'.$employee->uuid.'.pdf';

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    /**
     * Renders an employment offer from the selected candidate's pay, role, and joining terms.
     */
    public function generateOfferLetter(int $id, string $offerDate, ?int $internshipDurationMonths = null)
    {
        /** @var ?Employee $employeeRecord */
        $employeeRecord = Employee::where('id', $id)->selectEmployeeFields(['id', 'fname', 'mname', 'lname', 'reporting_manager_id', 'joining_date', 'basic_salary', 'ctc', 'designation_id', 'probation_period', 'employment_type'])->with(['reportingManager:id,name', 'designation:id,name'])->first();
        if (is_null($employeeRecord)) {
            return ApiPayload::result('error', 'Employee record not found.');
        }
        $candidateName = $employeeRecord->fullName;
        $reportingManager = $employeeRecord->reportingManager?->name ?? 'N/A';
        $joiningDate = Carbon::parse($employeeRecord->joining_date)->format('d F, Y');
        $offerDate = Carbon::parse($offerDate)->format('d F, Y');
        $salaryBifurcation = SalaryBifurcation::where('employee_id', $employeeRecord->id)->where('valid_to', null)->first();
        $fixedSalary = $salaryBifurcation ? $salaryBifurcation->ctc : $employeeRecord->ctc ?? $employeeRecord->basic_salary * 12;
        $designation = $employeeRecord->designation_id ? $employeeRecord->designation->name : 'N/A';
        $probationPeriod = $employeeRecord->probation_period;
        $employee = $employeeRecord->employment_type === EmploymentType::FTE;
        $intern = $employeeRecord->isIntern();
        $duration = $internshipDurationMonths === null ? null : $internshipDurationMonths.' '.Str::plural('month', $internshipDurationMonths);
        EmployeeDocumentAccessed::dispatch($employeeRecord, 'Offer Letter document generated.');

        return Pdf::loadView('backend.onBoardingDoc.offerLetter', compact('candidateName', 'reportingManager', 'joiningDate', 'fixedSalary', 'probationPeriod', 'designation', 'employee', 'intern', 'duration', 'offerDate'))->stream('Offer_Letter_'.str_replace(' ', '_', $candidateName).'.pdf');
    }

    /**
     * Uses the configured signing designation for HR letters and falls back to HR Manager.
     */
    private function hrDesignationName(): string
    {
        $id = (int) config('variable.hr_designation');

        return ($id > 0 ? Designation::whereKey($id)->value('name') : null) ?? 'HR Manager';
    }
}
