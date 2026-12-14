<?php

namespace App\Services\Workflow;

use App\Enums\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class WorkflowDefinition
{
    public const TRIGGERS = [
        'employee_created', 'onboarding_started', 'document_requested', 'document_submitted', 'document_approved', 'document_rejected',
        'reference_verification_completed', 'identity_assigned', 'onboarding_requirements_completed', 'account_provisioned',
        'joining_date_reached', 'employment_activated', 'probation_approaching_completion', 'probation_completed',
        'separation_recorded', 'last_working_date_reached', 'employee_deboarded', 'dues_clearance_completed', 'settlement_completed',
    ];

    public const CONDITIONS = [
        'employment_type', 'department', 'sub_department', 'designation', 'office', 'work_mode', 'probation',
        'document_status', 'reference_status', 'readiness', 'account_state', 'separation_type',
    ];

    public const AUTOMATIC = [
        'request_documents' => Permission::EmployeeOnboardingInvitationSend,
        'generate_code' => Permission::EmployeeCodeAssign,
        'provision_account' => Permission::EmployeeAccountCreate,
        'enable_access' => Permission::EmployeeAccountSuspensionUpdate,
        'activate_employment' => Permission::EmployeeActivate,
        'initialize_leave_quotas' => Permission::EmployeeActivate,
        'assign_default_projects' => Permission::EmployeeActivate,
        'complete_onboarding' => Permission::EmployeeOnboardingReview,
        'generate_letter' => Permission::EmployeeAppointmentLetterGenerate,
        'make_id_card_available' => Permission::EmployeeCardView,
        'send_notification' => Permission::EmployeeOnboardingInvitationSend,
        'suspend_access' => Permission::EmployeeAccountSuspensionUpdate,
        'mailbox_suspension' => Permission::EmployeeMailboxManage,
    ];

    public const HUMAN = [
        'request_references' => Permission::EmployeeReferencesCreate,
        'verify_documents' => Permission::EmployeeDocumentsVerify,
        'request_work_email' => Permission::EmployeeWorkEmailUpdate,
        'finalize_employment_details' => Permission::EmployeeWorkSettingsUpdate,
        'request_hr_approval' => Permission::EmployeeOnboardingReview,
        'request_manager_approval' => null,
        'probation_review' => Permission::EmployeeProbationReview,
        'initiate_asset_recovery' => Permission::EmployeeOffboardingReview,
        'request_departmental_clearance' => Permission::EmployeeOffboardingReview,
        'request_settlement_review' => Permission::EmployeeSettlementApprove,
    ];

    public const CONTROL = ['wait_for_event', 'wait_until', 'wait_for_readiness'];

    /**
     * Validates the trigger, steps, dependencies, permissions, and conditions before a workflow is saved or published.
     */
    public function validate(array $definition, User $actor): array
    {
        $condition = [
            'field' => ['required', Rule::in(self::CONDITIONS)],
            'operator' => 'required|in:eq,ne',
            'value' => 'required',
        ];
        $rules = [
            'trigger' => ['required', Rule::in(self::TRIGGERS)],
            'conditions' => 'sometimes|array|list|max:12',
            'conditions.*' => 'array:field,operator,value',
            'steps' => 'required|array|list|min:1|max:30',
            'steps.*' => 'array:key,type,depends_on,when,on_rejection_of,config,retries,timeout_minutes',
            'steps.*.key' => 'required|string|distinct|regex:/^[a-z][a-z0-9_]{0,39}$/D',
            'steps.*.type' => ['required', Rule::in([...array_keys(self::AUTOMATIC), ...array_keys(self::HUMAN), ...self::CONTROL])],
            'steps.*.depends_on' => 'sometimes|array|list|max:10',
            'steps.*.depends_on.*' => 'required|string|max:40',
            'steps.*.on_rejection_of' => 'sometimes|required|string|max:40',
            'steps.*.when' => 'sometimes|array|list|max:12',
            'steps.*.when.*' => 'array:field,operator,value',
            'steps.*.config' => 'sometimes|array|max:5',
            'steps.*.retries' => 'sometimes|integer|between:0,5',
            'steps.*.timeout_minutes' => 'sometimes|integer|between:1,43200',
        ];
        foreach ($condition as $key => $rule) {
            $rules['conditions.*.'.$key] = $rule;
            $rules['steps.*.when.*.'.$key] = $rule;
        }
        $definition = Validator::make($definition, $rules)->validate();
        $previous = [];
        $this->assertConditions($definition['conditions'] ?? []);
        foreach ($definition['steps'] as $index => &$step) {
            $type = $step['type'];
            $permission = self::AUTOMATIC[$type] ?? self::HUMAN[$type] ?? null;
            if ($permission !== null && ! $actor->can($permission->value)) {
                throw ValidationException::withMessages(["steps.$index.type" => 'You cannot configure this action.']);
            }
            foreach ($step['depends_on'] ?? [] as $dependency) {
                if (! isset($previous[$dependency])) {
                    throw ValidationException::withMessages(["steps.$index.depends_on" => 'Dependencies must reference earlier steps.']);
                }
            }
            if (isset($step['on_rejection_of'])) {
                $dependency = $step['on_rejection_of'];
                if (! isset($previous[$dependency]) || ! array_key_exists($previous[$dependency], self::HUMAN)
                    || in_array($dependency, $step['depends_on'] ?? [], true)) {
                    throw ValidationException::withMessages(["steps.$index.on_rejection_of" => 'Use a preceding human task as a rejection branch source.']);
                }
            }
            $this->assertConditions($step['when'] ?? []);
            $step['config'] = $this->config($type, $step['config'] ?? []);
            $previous[$step['key']] = $type;
        }
        unset($step);

        return $definition;
    }

    /**
     * Checks that each condition uses a value type accepted by the selected workflow field.
     */
    private function assertConditions(array $conditions): void
    {
        foreach ($conditions as $condition) {
            $value = $condition['value'];
            $rules = match ($condition['field']) {
                'department', 'sub_department', 'designation', 'office' => ['uuid'],
                'employment_type' => ['integer', 'between:1,4'],
                'work_mode' => ['in:remote,on_site'],
                'probation' => ['boolean'],
                'document_status' => ['in:pending,verified,rejected'],
                'reference_status' => ['in:missing,pending,verified,failed'],
                'readiness' => ['in:provision,activate,complete'],
                'account_state' => ['in:unprovisioned,disabled,enabled'],
                'separation_type' => ['in:resignation,termination,none'],
            };
            Validator::make(['value' => $value], ['value' => $rules])->validate();
        }
    }

    /**
     * Validates a workflow step's configuration using the rules for its action or wait type.
     */
    private function config(string $type, array $config): array
    {
        $rules = match ($type) {
            'request_documents' => [
                'types' => 'sometimes|array|list|max:20',
                'types.*' => ['required', 'uuid', 'distinct:ignore_case',
                    Rule::exists('employee_document_types', 'uuid')->where('status', 1)->withoutTrashed()],
            ],
            'wait_for_event' => ['event' => ['required', Rule::in(self::TRIGGERS)]],
            'wait_for_readiness' => ['stage' => 'required|in:provision,activate,complete'],
            'wait_until' => ['date' => 'required|in:joining_date,last_working_date,probation_end_date,delay',
                'delay_minutes' => 'required_if:date,delay|integer|between:1,43200'],
            'send_notification' => ['message' => 'required|string|max:500'],
            'generate_letter' => ['document_type' => ['required', 'uuid',
                Rule::exists('employee_document_types', 'uuid')->where('status', 1)->withoutTrashed()]],
            'mailbox_suspension' => ['enabled' => 'required|accepted', 'suspended' => 'required|boolean'],
            default => [],
        };
        if (array_diff_key($config, array_filter($rules, fn ($key) => ! str_contains($key, '.'), ARRAY_FILTER_USE_KEY)) !== []) {
            throw ValidationException::withMessages(['config' => 'The action contains unrecognized configuration fields.']);
        }

        return Validator::make($config, $rules)->validate();
    }

    /**
     * Provides starter definitions for common onboarding, probation, and separation workflows.
     */
    public function templates(): array
    {
        $onboarding = function (int $employmentType, string $trigger = 'onboarding_started'): array {
            return [
                'trigger' => $trigger,
                'conditions' => [['field' => 'employment_type', 'operator' => 'eq', 'value' => $employmentType]],
                'steps' => [
                    ['key' => 'request_documents', 'type' => 'request_documents'],
                    ['key' => 'verify_documents', 'type' => 'verify_documents', 'depends_on' => ['request_documents']],
                    ['key' => 'finalize_employment', 'type' => 'finalize_employment_details', 'depends_on' => ['verify_documents']],
                    ['key' => 'assign_code', 'type' => 'generate_code', 'depends_on' => ['finalize_employment']],
                    ['key' => 'assign_email', 'type' => 'request_work_email', 'depends_on' => ['finalize_employment']],
                    ['key' => 'review', 'type' => 'request_hr_approval', 'depends_on' => ['assign_code', 'assign_email']],
                    ['key' => 'ready', 'type' => 'wait_for_readiness', 'depends_on' => ['review'], 'config' => ['stage' => 'provision']],
                    ['key' => 'provision', 'type' => 'provision_account', 'depends_on' => ['ready']],
                    ['key' => 'joining', 'type' => 'wait_until', 'depends_on' => ['provision'], 'config' => ['date' => 'joining_date']],
                    ['key' => 'activate', 'type' => 'activate_employment', 'depends_on' => ['joining']],
                ],
            ];
        };
        $separation = [
            ['key' => 'clearance', 'type' => 'request_departmental_clearance'],
            ['key' => 'asset_recovery', 'type' => 'initiate_asset_recovery'],
        ];
        $direct = $onboarding(1, 'employee_created');
        $direct['conditions'] = [];

        return [
            'full_time' => $onboarding(1),
            'intern' => $onboarding(4),
            'contract' => $onboarding(2),
            'direct_hire' => $direct,
            'probation' => ['trigger' => 'probation_approaching_completion', 'steps' => [['key' => 'review', 'type' => 'probation_review']]],
            'resignation' => ['trigger' => 'separation_recorded', 'conditions' => [['field' => 'separation_type', 'operator' => 'eq', 'value' => 'resignation']], 'steps' => $separation],
            'termination' => ['trigger' => 'separation_recorded', 'conditions' => [['field' => 'separation_type', 'operator' => 'eq', 'value' => 'termination']], 'steps' => $separation],
            'deboarding_fnf' => ['trigger' => 'employee_deboarded', 'steps' => [['key' => 'settlement_review', 'type' => 'request_settlement_review']]],
        ];
    }
}
