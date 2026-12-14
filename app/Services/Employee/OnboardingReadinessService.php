<?php

namespace App\Services\Employee;

use App\Enums\Employee\DocumentStatus;
use App\Enums\Employee\EmployeeStatus;
use App\Enums\Employee\ReferenceStatus;
use App\Enums\Permission;
use App\Models\Employee;
use App\Models\EmployeeDocumentType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class OnboardingReadinessService
{
    public const EMPLOYMENT_FIELDS = [
        'primary_hq_id', 'reporting_manager_id', 'people_manager_id', 'appointment_date', 'ctc',
    ];

    public const DEFAULTS = [
        'minimum_references' => 0,
        'require_verified_references' => false,
        'required_employment_fields' => [],
        'require_hr_approval' => false,
        'require_manager_approval' => false,
        'policy_required_from' => 'provision',
        'allow_pre_joining_access' => false,
        'require_enabled_account_for_completion' => true,
        'work_email_domains' => [],
        'access_during_notice' => true,
    ];

    public function __construct(private readonly EmployeePolicySettings $settings) {}

    /**
     * Loads the policy used to check employee account provisioning, employment activation, and onboarding completion.
     */
    public function policy(): array
    {
        return $this->settings->get('onboarding', self::DEFAULTS);
    }

    /**
     * Evaluates documents, references, identity, and approvals and groups outstanding requirements by onboarding stage.
     */
    public function evaluate(Employee $employee): array
    {
        $policy = $this->policy();
        $review = $employee->onboarding_review ?? [];
        $eligibleState = in_array($employee->status, [EmployeeStatus::Onboarding, EmployeeStatus::Active, EmployeeStatus::Probation], true)
            && $employee->exit_type === null;
        $domains = array_map(strtolower(...), $policy['work_email_domains']);
        $workEmailValid = filter_var($employee->work_email, FILTER_VALIDATE_EMAIL) !== false;
        $workEmailDomain = $workEmailValid ? strtolower(substr(strrchr($employee->work_email, '@'), 1)) : null;
        $requirements = [
            'eligible_employment' => $this->requirement($eligibleState, 'provision', false),
            'employment_details' => $this->requirement(
                $employee->joining_date !== null && $employee->employment_type !== null && $employee->department_id !== null
                && $employee->sub_department_id !== null && $employee->designation_id !== null,
                'provision', false,
            ),
            'employee_code' => $this->requirement(filled($employee->employee_code), 'provision', false),
            'personal_email' => $this->requirement(filter_var($employee->personal_email, FILTER_VALIDATE_EMAIL) !== false, 'provision', false),
            'work_email' => $this->requirement($workEmailValid && ($domains === [] || in_array($workEmailDomain, $domains, true)), 'provision', false),
            'provisioned_account' => $this->requirement($employee->user !== null, 'activate', false),
            'email_consistency' => $this->requirement($employee->user === null
                || strcasecmp((string) $employee->work_email, (string) $employee->user->email) === 0, 'activate', false),
            'joining_date_reached' => $this->requirement($employee->joining_date !== null && $employee->joining_date <= today()->toDateString(), 'activate', false),
            'employment_activated' => $this->requirement(in_array($employee->status, [EmployeeStatus::Active, EmployeeStatus::Probation], true), 'complete', false),
        ];
        $stage = $policy['policy_required_from'];
        $types = EmployeeDocumentType::active()->where('is_mandatory', true)->get();
        if ($types->isNotEmpty()) {
            $requests = $employee->documentRequests()->whereIn('employee_document_type_id', $types->modelKeys())
                ->with('latestSubmission')->get()->groupBy('employee_document_type_id');
            foreach ($types as $type) {
                $met = ($requests->get($type->id) ?? collect())->contains(function ($request) use ($type) {
                    $document = $request->latestSubmission;

                    return $document !== null && $document->status !== DocumentStatus::Rejected
                        && (! $type->requires_verification || $document->status === DocumentStatus::Verified)
                        && (! $type->is_physically_required || $document->physically_received_at !== null);
                });
                $requirements['document.'.$type->uuid] = $this->requirement($met, $stage, true);
            }
        }

        if ($policy['minimum_references'] > 0) {
            $references = collect($employee->references);
            $count = $policy['require_verified_references']
                ? $references->where('is_verified', ReferenceStatus::Verified->value)->count() : $references->count();
            $requirements['references'] = $this->requirement($count >= $policy['minimum_references'], $stage, true);
        }
        foreach ($policy['required_employment_fields'] as $field) {
            $requirements[$field] = $this->requirement(filled($employee->{$field}), $stage, true);
        }
        if ($policy['require_hr_approval']) {
            $requirements['hr_approval'] = $this->requirement(isset($review['approvals']['hr']), $stage, true);
        }
        if ($policy['require_manager_approval']) {
            $requirements['manager_approval'] = $this->requirement(
                $employee->reporting_manager_id !== null
                    && ($review['approvals']['manager']['actor_id'] ?? null) === $employee->reporting_manager_id, $stage, true,
            );
        }
        if ($policy['require_enabled_account_for_completion']) {
            $requirements['enabled_account'] = $this->requirement($employee->user?->status === true, 'complete', true);
        }

        $exceptions = [];
        foreach ($requirements as $key => &$requirement) {
            if ($requirement['waivable'] && ! $requirement['met'] && isset($review['exceptions'][$key])) {
                $requirement['met'] = true;
                $exceptions[$key] = $review['exceptions'][$key];
            }
        }
        unset($requirement);

        $completed = array_keys(array_filter($requirements, fn (array $requirement) => $requirement['met']));
        $blocking = [];
        $stages = array_flip(['provision', 'activate', 'complete']);
        foreach ($stages as $operation => $index) {
            $blocking[$operation] = array_keys(array_filter($requirements, fn (array $requirement) => ! $requirement['met'] && $stages[$requirement['required_from']] <= $index));
        }

        return [
            'ready' => $blocking['complete'] === [],
            'requirements' => $requirements,
            'completed' => $completed,
            'pending' => $blocking['complete'],
            'blocking' => $blocking,
            'exceptions' => $exceptions,
            'eligible' => array_map(fn (array $blocks) => $blocks === [], $blocking),
        ];
    }

    /**
     * Rejects the requested onboarding action when a requirement due at that stage remains outstanding.
     */
    public function enforce(Employee $employee, string $stage): void
    {
        // Review and policy changes serialize with lifecycle operations, as do document/request mutations.
        $this->settings->lock('onboarding');
        $blocking = $this->evaluate($employee)['blocking'][$stage];
        if ($blocking !== []) {
            throw ValidationException::withMessages(['readiness' => $blocking]);
        }
    }

    /**
     * Records onboarding sign-off by authorized HR staff or the employee's assigned reporting manager.
     */
    public function approve(Employee $employee, User $actor, string $approval): void
    {
        DB::transaction(function () use ($employee, $actor, $approval) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            abort_if($employee->user_id === $actor->id || $employee->exit_type !== null, 403);
            abort_unless($approval === 'hr'
                ? $actor->can(Permission::EmployeeOnboardingReview->value)
                : $actor->id === $employee->reporting_manager_id, 403);

            $review = $employee->onboarding_review ?? [];
            $review['approvals'][$approval] = ['actor_id' => $actor->id, 'at' => now()->toISOString()];
            $employee->forceFill(['onboarding_review' => $review])->save();
            activity('onboarding')->performedOn($employee)->causedBy($actor)
                ->event('approved')->withProperties(['approval' => $approval])->log('Onboarding approved');
        });
    }

    /**
     * Records a reasoned and audited exception for a requirement that the policy permits HR to waive.
     */
    public function except(Employee $employee, User $actor, string $key, string $reason): void
    {
        abort_unless($actor->can(Permission::EmployeeOnboardingException->value), 403);
        DB::transaction(function () use ($employee, $actor, $key, $reason) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            $requirement = $this->evaluate($employee)['requirements'][$key] ?? null;
            abort_unless($requirement !== null && $requirement['waivable'] && filled(trim($reason)), 422, 'A policy requirement and reason are required.');

            $review = $employee->onboarding_review ?? [];
            $review['exceptions'][$key] = ['reason' => $reason, 'approved_at' => now()->toISOString()];
            $employee->forceFill(['onboarding_review' => $review])->save();
            activity('onboarding')->performedOn($employee)->causedBy($actor)
                ->event('exception_approved')->withProperties(['requirement' => $key, 'reason' => $reason])->log('Onboarding exception approved');
        });
    }

    /**
     * Builds one readiness item with its current result, first blocking stage, and waiver eligibility.
     */
    private function requirement(bool $met, string $stage, bool $waivable): array
    {
        return ['met' => $met, 'required_from' => $stage, 'waivable' => $waivable];
    }
}
