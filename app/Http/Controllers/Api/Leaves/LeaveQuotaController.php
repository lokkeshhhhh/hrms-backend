<?php

namespace App\Http\Controllers\Api\Leaves;

use App\Enums\Leaves\LeaveLedgerType;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\LeaveCycleRun;
use App\Models\LeaveLog;
use App\Models\LeaveQuota;
use App\Services\Leaves\LeaveLedger;
use App\Services\Leaves\LeaveQuotaService;
use App\Support\ApiPayload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class LeaveQuotaController extends Controller
{
    public function __construct(private readonly LeaveLedger $ledger, private readonly LeaveQuotaService $quotas) {}

    public function index(Request $request)
    {
        return $this->balances($request, $this->filter(LeaveQuota::query(), $request));
    }

    public function me(Request $request)
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 404);

        return $this->balances($request, $this->filter(LeaveQuota::where('employee_id', $employee->id), $request));
    }

    public function employee(Request $request, Employee $employee)
    {
        abort_unless($request->user()->can('leave_quota.read') || ($request->user()->can('leave.read') && $request->user()->employee?->id === $employee->id), 403);

        return $this->balances($request, $this->filter(LeaveQuota::where('employee_id', $employee->id), $request));
    }

    public function show(Request $request, LeaveQuota $quota)
    {
        $this->authorizeRead($request, $quota);

        return ApiPayload::send($this->balance($quota->load('leaveType', 'leaveYear')));
    }

    public function adjust(Request $request)
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'], 'leave_type_id' => ['required', 'integer', 'exists:leave_types,id'],
            'leave_year_id' => ['required', 'integer', 'exists:leave_years,id'], 'quantity' => ['required', 'numeric', 'decimal:0,2', 'between:-999999.99,999999.99', 'not_in:0'],
            'reason' => ['required', 'string', 'max:2000'], 'idempotency_key' => ['required', 'uuid'],
            'effective_on' => ['required', 'date_format:Y-m-d'],
        ]);

        return ApiPayload::send($this->balance($this->quotas->adjust($data, $request->user()->id)));
    }

    public function allocate(Request $request, bool $preview = false)
    {
        $data = $request->validate([
            'employee_ids' => ['required', 'array', 'list', 'between:1,100'],
            'employee_ids.*' => ['required', 'integer', 'distinct', 'exists:employees,id'],
            'effective_on' => ['required', 'date_format:Y-m-d'],
        ]);

        return ApiPayload::send($this->quotas->allocate($data['employee_ids'], $data['effective_on'], $preview, $request->user()->id));
    }

    public function reconcile(Request $request)
    {
        $data = $request->validate(['leave_quota_id' => ['required', 'integer', 'exists:leave_quotas,id']]);
        $result = DB::transaction(function () use ($data) {
            $quota = LeaveQuota::lockForUpdate()->findOrFail($data['leave_quota_id']);

            return $this->ledger->reconcile($quota);
        });

        return ApiPayload::send(['consistent' => $result === [], 'expected_components' => $result]);
    }

    public function transactions(Request $request, LeaveQuota $quota)
    {
        $this->authorizeRead($request, $quota);

        return $this->logs($request, $quota->transactions()->getQuery());
    }

    public function logs(Request $request, ?Builder $query = null)
    {
        $filters = $request->validate(['transaction_type' => ['nullable', Rule::enum(LeaveLedgerType::class)],
            'from' => ['nullable', 'date_format:Y-m-d'], 'until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from']]);
        $query ??= LeaveLog::query()->whereHas('leaveQuota', fn ($q) => $this->filter($q, $request));
        if (! $request->user()->can('leave_quota.log') && ! $request->user()->can('leave_report.read')) {
            $query->whereRelation('leaveQuota', 'employee_id', $request->user()->employee?->id ?? 0);
        }

        return $this->page($request, $query
            ->when($filters['transaction_type'] ?? null, fn ($q, $type) => $q->where('transaction_type', $type))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('effective_on', '>=', $from))
            ->when($filters['until'] ?? null, fn ($q, $until) => $q->where('effective_on', '<=', $until)));
    }

    public function runs(Request $request)
    {
        $filters = $request->validate(['leave_year_id' => ['nullable', 'integer'], 'kind' => ['nullable', 'in:allocation,proration,initialization']]);

        return $this->page($request, LeaveCycleRun::whereIn('kind', ['allocation', 'proration', 'initialization'])
            ->when($filters['leave_year_id'] ?? null, fn ($q, $value) => $q->where('leave_year_id', $value))
            ->when($filters['kind'] ?? null, fn ($q, $value) => $q->where('kind', $value)));
    }

    public function usage(Request $request)
    {
        return $this->page($request, $this->filter(Leave::query(), $request)->whereIn('status', [1, 2])
            ->select(['employee_id', 'leave_type_id', 'leave_year_id', 'status'])->selectRaw('sum(quantity) as quantity, count(*) as dates, max(id) as ordered_id')
            ->groupBy('employee_id', 'leave_type_id', 'leave_year_id', 'status'), 'ordered_id');
    }

    public function carryForward(Request $request)
    {
        return $this->logs($request, LeaveLog::where('transaction_type', 'carry_forward')->whereHas('leaveQuota', fn ($q) => $this->filter($q, $request)));
    }

    private function balances(Request $request, Builder $query)
    {
        return ApiPayload::paginated($query->with(['leaveType', 'leaveYear'])
            ->orderBy('id', $request->input('direction') === 'asc' ? 'asc' : 'desc')->paginate($this->size($request))
            ->through($this->balance(...)));
    }

    private function balance(LeaveQuota $quota): array
    {
        return $quota->toArray() + ['available' => LeaveLedger::decimal($this->ledger->available($quota))];
    }

    private function authorizeRead(Request $request, LeaveQuota $quota): void
    {
        abort_unless($request->user()->can('leave_quota.read') || ($request->user()->can('leave.read')
            && $request->user()->employee?->id === $quota->employee_id), 404);
    }

    private function filter(Builder $query, Request $request): Builder
    {
        $filters = $request->validate(['employee_id' => ['nullable', 'integer'], 'leave_type_id' => ['nullable', 'integer'],
            'leave_year_id' => ['nullable', 'integer'], 'search' => ['nullable', 'string', 'max:100']]);
        foreach (['employee_id', 'leave_type_id', 'leave_year_id'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        return $query->when($filters['search'] ?? null, fn ($q, $search) => $q->whereRelation('employee', 'fname', 'ilike', "%{$search}%"));
    }

    private function page(Request $request, Builder $query, string $sort = 'id')
    {
        return ApiPayload::paginated($query->orderBy($sort, $request->input('direction') === 'asc' ? 'asc' : 'desc')
            ->paginate($this->size($request))->through(function ($record) {
                $data = $record->toArray();
                unset($data['ordered_id']);

                return $data;
            }));
    }

    private function size(Request $request): int
    {
        return min(100, max(1, $request->integer('per_page', 25)));
    }
}
