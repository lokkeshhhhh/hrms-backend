<?php

namespace App\Services\Workflow;

use App\Enums\Employee\DocumentRequestStatus;
use App\Enums\Employee\EmployeeStatus;
use App\Enums\Employee\ExitType;
use App\Mail\WorkflowEmployeeNotification;
use App\Models\Employee;
use App\Models\EmployeeDocumentType;
use App\Models\User;
use App\Services\Employee\DocumentService;
use App\Services\Employee\EmployeeAccountService;
use App\Services\Employee\EmployeeCardService;
use App\Services\Employee\EmployeeEmailService;
use App\Services\Employee\EmployeeIdService;
use App\Services\Employee\EmploymentLetterService;
use App\Services\Employee\EmploymentSetupService;
use App\Services\Employee\OnboardingReadinessService;
use App\Services\Employee\OnboardingService;
use App\Services\Employee\ProbationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

final class WorkflowActions
{
    public function __construct(
        private readonly DocumentService $documents,
        private readonly EmployeeIdService $codes,
        private readonly EmployeeAccountService $accounts,
        private readonly EmployeeEmailService $mailboxes,
        private readonly OnboardingService $onboarding,
        private readonly OnboardingReadinessService $readiness,
        private readonly EmploymentSetupService $employment,
        private readonly EmployeeCardService $cards,
        private readonly EmploymentLetterService $letters,
        private readonly ProbationService $probation,
    ) {}

    public function execute(array $step, Employee $employee, User $actor, array &$files): void
    {
        $type = $step['type'];
        $config = $step['config'] ?? [];
        abort_unless($actor->can(WorkflowDefinition::AUTOMATIC[$type]->value), 403);

        match ($type) {
            'request_documents' => $this->requestDocuments($employee, $actor, $config),
            'generate_code' => $this->codes->assign($employee, $actor),
            'provision_account' => $this->accounts->provision($employee, $actor),
            'enable_access' => $this->accounts->setAccess($employee, $actor, true),
            'suspend_access' => $this->accounts->setAccess($employee, $actor, false),
            'activate_employment' => $this->onboarding->activateEmployee($employee, $actor),
            'complete_onboarding' => $this->onboarding->complete($employee, $actor),
            'initialize_leave_quotas' => $this->initialize($employee, true),
            'assign_default_projects' => $this->initialize($employee, false),
            'make_id_card_available' => abort_unless($this->cards->eligible($employee), 422),
            'generate_letter' => $this->generateLetter($employee, $actor, $config, $files),
            'send_notification' => $this->notify($employee, $config['message']),
            'mailbox_suspension' => $this->mailbox($employee, $actor, $config),
        };
    }

    public function conditionsMatch(Employee $employee, array $conditions): bool
    {
        foreach ($conditions as $condition) {
            $expected = $condition['value'];
            $value = match ($condition['field']) {
                'employment_type' => $employee->employment_type?->value,
                'department' => $employee->department?->uuid,
                'sub_department' => $employee->subDepartment?->uuid,
                'designation' => $employee->designation?->uuid,
                'office' => $employee->primaryHeadquarter?->uuid,
                'work_mode' => $employee->is_wfh ? 'remote' : 'on_site',
                'probation' => $employee->is_probation ?? false,
                'document_status' => $this->documentStatus($employee),
                'reference_status' => $this->referenceStatus($employee),
                'readiness' => $this->ready($employee, (string) $expected) ? $expected : null,
                'account_state' => match (true) {
                    $employee->user === null => 'unprovisioned',
                    $employee->user->status => 'enabled',
                    default => 'disabled',
                },
                'separation_type' => match ($employee->exit_type) {
                    ExitType::Resignation => 'resignation',
                    ExitType::Termination => 'termination',
                    default => 'none',
                },
            };
            $equal = $value !== null && (string) $value === (string) $expected;
            if ($equal !== ($condition['operator'] === 'eq')) {
                return false;
            }
        }

        return true;
    }

    public function ready(Employee $employee, string $stage): bool
    {
        return $this->readiness->evaluate($employee)['eligible'][$stage];
    }

    public function approve(string $type, Employee $employee, User $actor, string $reason): void
    {
        $permission = WorkflowDefinition::HUMAN[$type];
        abort_unless($permission === null ? $employee->reporting_manager_id === $actor->id : $actor->can($permission->value), 403);
        match ($type) {
            'request_hr_approval' => $this->readiness->approve($employee, $actor, 'hr'),
            'request_manager_approval' => $this->readiness->approve($employee, $actor, 'manager'),
            'probation_review' => $this->probation->review($employee, $actor, 'hr', $reason),
            'request_work_email' => abort_unless(filled($employee->work_email), 422, 'Assign the work email before completing the task.'),
            'finalize_employment_details' => abort_unless($employee->joining_date !== null && $employee->employment_type !== null
                && $employee->department_id && $employee->sub_department_id && $employee->designation_id, 422, 'Finalize the employment details first.'),
            default => null,
        };
    }

    public function discardUploads(array $files): void
    {
        $this->documents->discardUploads($files);
    }

    private function requestDocuments(Employee $employee, User $actor, array $config): void
    {
        abort_if($employee->exit_type !== null, 422);
        $types = EmployeeDocumentType::active()
            ->when(isset($config['types']), fn ($query) => $query->whereIn('uuid', $config['types']),
                fn ($query) => $query->where('is_mandatory', true))
            ->orderBy('id')->sharedLock()->get();
        if (isset($config['types'])) {
            abort_unless($types->count() === count($config['types']), 422, 'A configured document type is no longer available.');
        }
        foreach ($types as $type) {
            $this->documents->requestDocument($employee, $type, null, $actor->id);
        }
    }

    private function initialize(Employee $employee, bool $leaves): void
    {
        abort_unless($employee->exit_type === null && in_array($employee->status, [EmployeeStatus::Active, EmployeeStatus::Probation], true), 422);
        if ($leaves) {
            $this->employment->initializeLeaveQuotas($employee);
        } else {
            $this->employment->initializeDefaultProjects($employee);
        }
    }

    private function generateLetter(Employee $employee, User $actor, array $config, array &$files): void
    {
        abort_unless($employee->appointment_date !== null && $employee->exit_type === null, 422, 'A formal appointment date is required.');
        $type = EmployeeDocumentType::active()->where('uuid', $config['document_type'])->sharedLock()->firstOrFail();
        $request = $this->documents->requestDocument($employee, $type, 'Appointment Letter', $actor->id);
        if ($request->latestSubmission()->exists()) {
            return;
        }
        $response = $this->letters->printAppointmentLetter($employee->id);
        abort_unless($response->isSuccessful() && str_contains((string) $response->headers->get('Content-Type'), 'application/pdf'),
            422, 'The appointment letter could not be generated with the available employee details.');
        $pdf = $response->getContent();
        $path = tempnam(sys_get_temp_dir(), 'hrms-letter-');
        if ($path === false) {
            throw new RuntimeException('Could not open temporary storage for the appointment letter.');
        }
        try {
            if (! is_string($pdf) || file_put_contents($path, $pdf) !== strlen($pdf)) {
                throw new RuntimeException('Could not render the appointment letter.');
            }
            $this->documents->saveUpload($request, new UploadedFile($path, 'appointment-letter.pdf', 'application/pdf', null, true), $files, $actor->id);
        } finally {
            unlink($path);
        }
    }

    private function notify(Employee $employee, string $message): void
    {
        abort_unless(filter_var($employee->personal_email, FILTER_VALIDATE_EMAIL), 422);
        Mail::to($employee->personal_email)->queue((new WorkflowEmployeeNotification($message))->afterCommit());
    }

    private function mailbox(Employee $employee, User $actor, array $config): void
    {
        abort_unless(config('variable.workflow_mailbox_enabled') && $config['enabled'], 422, 'Mailbox automation is disabled.');
        $this->mailboxes->setSuspended($employee, $actor, (bool) $config['suspended']);
    }

    private function documentStatus(Employee $employee): string
    {
        $statuses = $employee->documentRequests()->pluck('status')->all();

        return match (true) {
            in_array((string) DocumentRequestStatus::Rejected->value, array_map(strval(...), $statuses), true) => 'rejected',
            $statuses !== [] && array_unique(array_map(strval(...), $statuses)) === [(string) DocumentRequestStatus::Fulfilled->value] => 'verified',
            default => 'pending',
        };
    }

    private function referenceStatus(Employee $employee): string
    {
        $references = $employee->references;
        if ($references === []) {
            return 'missing';
        }
        $statuses = array_column($references, 'is_verified');

        return match (true) {
            in_array(0, $statuses, true) => 'failed',
            count($statuses) !== count($references) || in_array(null, $statuses, true) => 'pending',
            default => 'verified',
        };
    }
}
