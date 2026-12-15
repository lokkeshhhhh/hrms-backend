<?php

namespace App\Http\Controllers\Api\Leaves;

use App\Enums\Employee\EmploymentType;
use App\Enums\Leaves\LeavePolicyState;
use App\Http\Controllers\Controller;
use App\Http\Requests\Leaves\LeavePolicyRequest;
use App\Http\Requests\Leaves\LeavePolicyRuleRequest;
use App\Models\Employee;
use App\Models\LeavePolicy;
use App\Models\LeavePolicyAssignment;
use App\Models\LeavePolicyRule;
use App\Services\Leaves\LeavePolicyService;
use App\Support\ApiPayload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class LeavePolicyController extends Controller
{
    public function __construct(private readonly LeavePolicyService $service) {}

    public function index(Request $request)
    {
        $data = $request->validate(['state' => ['sometimes', Rule::enum(LeavePolicyState::class)],
            'search' => ['nullable', 'string', 'max:100']]);
        $query = LeavePolicy::query()->when($data['state'] ?? null, fn ($q, $state) => $q->where('state', $state))
            ->when($data['search'] ?? null, fn ($q, $search) => $q->where(fn ($q) => $q->where('name', 'ilike', "%{$search}%")->orWhere('code', 'ilike', "%{$search}%")));

        return $this->page($request, $query);
    }

    public function store(LeavePolicyRequest $request)
    {
        return ApiPayload::send($this->service->version(null, $request->validated()), code: 201);
    }

    public function show(LeavePolicy $leavePolicy)
    {
        return ApiPayload::send($leavePolicy);
    }

    public function update(LeavePolicyRequest $request, LeavePolicy $leavePolicy)
    {
        return ApiPayload::send($this->service->version($leavePolicy, $request->validated()));
    }

    public function destroy(LeavePolicy $leavePolicy)
    {
        DB::transaction(function () use ($leavePolicy) {
            $leavePolicy = LeavePolicy::lockForUpdate()->findOrFail($leavePolicy->id);
            $this->service->draft($leavePolicy);
            $leavePolicy->rules()->delete();
            $leavePolicy->deleteOrFail();
        });

        return response()->noContent();
    }

    public function publish(LeavePolicy $leavePolicy)
    {
        return ApiPayload::send($this->service->publish($leavePolicy));
    }

    public function archive(LeavePolicy $leavePolicy)
    {
        return ApiPayload::send($this->service->archive($leavePolicy));
    }

    public function duplicate(Request $request, LeavePolicy $leavePolicy)
    {
        $data = $request->validate(['code' => ['required', 'regex:/^[a-z][a-z0-9_]*$/D', 'max:64'], 'name' => ['sometimes', 'string', 'max:150']]);

        return ApiPayload::send($this->service->version($leavePolicy, $data, true), code: 201);
    }

    public function versions(Request $request, LeavePolicy $leavePolicy)
    {
        return $this->page($request, LeavePolicy::where('code', $leavePolicy->code)->orderByDesc('version'));
    }

    public function rules(Request $request, LeavePolicy $leavePolicy)
    {
        return $this->page($request, $leavePolicy->rules()->getQuery()->with('leaveType'));
    }

    public function storeRule(LeavePolicyRuleRequest $request, LeavePolicy $leavePolicy)
    {
        return ApiPayload::send($this->service->saveRule($leavePolicy, null, $request->validated()), code: 201);
    }

    public function updateRule(LeavePolicyRuleRequest $request, LeavePolicy $leavePolicy, LeavePolicyRule $rule)
    {
        abort_unless($rule->leave_policy_id === $leavePolicy->id, 404);

        return ApiPayload::send($this->service->saveRule($leavePolicy, $rule, $request->validated()));
    }

    public function destroyRule(LeavePolicy $leavePolicy, LeavePolicyRule $rule)
    {
        abort_unless($rule->leave_policy_id === $leavePolicy->id, 404);
        DB::transaction(function () use ($leavePolicy, $rule) {
            $this->service->draft(LeavePolicy::lockForUpdate()->findOrFail($leavePolicy->id));
            $rule->deleteOrFail();
        });

        return response()->noContent();
    }

    public function employees(Request $request, LeavePolicy $leavePolicy)
    {
        $versions = LeavePolicy::where('code', $leavePolicy->code)->select('id');

        return $this->page($request, LeavePolicyAssignment::whereIn('leave_policy_id', $versions)->with('employee:id,uuid,fname,lname,employee_code'));
    }

    public function assignments(Request $request)
    {
        $data = $request->validate(['employee_id' => ['nullable', 'integer'], 'leave_policy_id' => ['nullable', 'integer'], 'date' => ['nullable', 'date_format:Y-m-d']]);
        $query = LeavePolicyAssignment::with(['leavePolicy', 'employee:id,uuid,fname,lname,employee_code']);
        foreach (['employee_id', 'leave_policy_id'] as $field) {
            if (isset($data[$field])) {
                $query->where($field, $data[$field]);
            }
        }
        if (isset($data['date'])) {
            $this->service->effective($query, $data['date']);
        }

        return $this->page($request, $query);
    }

    public function assign(Request $request, ?LeavePolicyAssignment $assignment = null)
    {
        $data = $request->validate([
            'employee_id' => [$assignment ? 'prohibited' : 'required', 'integer', 'exists:employees,id'],
            'leave_policy_id' => [$assignment ? 'sometimes' : 'required', 'integer', 'exists:leave_policies,id'],
            'effective_from' => [$assignment ? 'sometimes' : 'required', 'date_format:Y-m-d'],
            'effective_until' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $data += $assignment?->only(['employee_id', 'leave_policy_id', 'effective_from', 'effective_until']) ?? [];
        $this->validateWindow($data);

        return ApiPayload::send($this->service->assign(Employee::findOrFail($data['employee_id']), LeavePolicy::findOrFail($data['leave_policy_id']),
            $data, $request->user()->id, $assignment), code: $assignment ? 200 : 201);
    }

    public function bulk(Request $request)
    {
        $data = $request->validate([
            'employee_ids' => ['required_without_all:department_id,designation_id,hq_id,employment_type', 'array', 'list', 'between:1,1000'],
            'employee_ids.*' => ['required', 'integer', 'distinct', 'exists:employees,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'designation_id' => ['nullable', 'integer', 'exists:designations,id'],
            'hq_id' => ['nullable', 'integer', 'exists:headquarters,id'],
            'employment_type' => ['nullable', Rule::enum(EmploymentType::class)],
            'leave_policy_id' => ['required', 'integer', 'exists:leave_policies,id'],
            'effective_from' => ['required', 'date_format:Y-m-d'],
            'effective_until' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $this->validateWindow($data);
        $policy = LeavePolicy::findOrFail($data['leave_policy_id']);
        $count = DB::transaction(function () use ($request, $data, $policy) {
            $employees = Employee::query();
            foreach (['department_id', 'designation_id', 'employment_type'] as $field) {
                if (isset($data[$field])) {
                    $employees->where($field, $data[$field]);
                }
            }
            if (isset($data['hq_id'])) {
                $employees->where(fn ($q) => $q->where('primary_hq_id', $data['hq_id'])->orWhere('secondary_hq_id', $data['hq_id']));
            }
            if (isset($data['employee_ids'])) {
                $employees->whereKey($data['employee_ids']);
            }
            abort_if($employees->count() > 1000, 422, 'Limit each assignment batch to 1,000 employees.');
            $count = 0;
            $employees->eachById(function (Employee $employee) use ($policy, $data, $request, &$count) {
                $this->service->assign($employee, $policy, $data, $request->user()->id);
                $count++;
            });

            return $count;
        }, 3);

        return ApiPayload::send(['assigned' => $count], code: 201);
    }

    public function removeAssignment(LeavePolicyAssignment $assignment)
    {
        DB::transaction(function () use ($assignment) {
            Employee::lockForUpdate()->findOrFail($assignment->employee_id);
            $assignment->refresh();
            abort_if($assignment->effective_from < today()->toDateString(), 409, 'Historical assignments must be retained.');
            $assignment->deleteOrFail();
        });

        return response()->noContent();
    }

    public function employee(Request $request, Employee $employee)
    {
        abort_unless($request->user()->employee?->id === $employee->id || $request->user()->can('leave_policy.read'), 403);
        $data = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        [$policy,$assignment] = $this->service->context($employee, $data['date'] ?? today()->toDateString());

        return ApiPayload::send(['leave_policy' => $policy, 'assignment' => $assignment]);
    }

    private function page(Request $request, Builder $query)
    {
        return ApiPayload::paginated($query->orderBy('id', $request->input('direction') === 'asc' ? 'asc' : 'desc')
            ->paginate(min(100, max(1, $request->integer('per_page', 25)))));
    }

    private function validateWindow(array $data): void
    {
        abort_if(isset($data['effective_until']) && $data['effective_until'] < $data['effective_from'], 422, 'The assignment end must be on or after its start.');
    }
}
