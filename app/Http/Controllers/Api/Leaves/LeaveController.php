<?php

namespace App\Http\Controllers\Api\Leaves;

use App\Enums\Leaves\LeaveDuration;
use App\Enums\Leaves\LeaveStatus;
use App\Events\ActivityLog;
use App\Http\Controllers\Controller;
use App\Http\Requests\LeaveRequest;
use App\Http\Resources\LeaveResource;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Leave;
use App\Models\LeavePolicyRule;
use App\Policies\LeavePolicy;
use App\Services\Leaves\LeaveCalendarService;
use App\Services\Leaves\LeaveDecisionService;
use App\Services\Leaves\LeavePolicyService;
use App\Services\Leaves\LeaveReviewService;
use App\Services\Leaves\LeaveService;
use App\Support\ApiPayload;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

final class LeaveController extends Controller
{
    public function __construct(
        private readonly LeaveService $service,
        private readonly LeaveDecisionService $decisions,
        private readonly LeavePolicy $access,
        private readonly LeavePolicyService $policies,
    ) {}

    public function index(Request $request, string $view = 'all')
    {
        $query = $this->query($request, $view);
        $page = $query->with(['leaveType', 'employee:id,uuid,fname,lname,employee_code', 'leaveYear'])
            ->orderBy($request->input('sort') === 'created_at' ? 'created_at' : 'date', $request->input('direction') === 'asc' ? 'asc' : 'desc')
            ->orderByDesc('id')->paginate($this->perPage($request))
            ->through(fn (Leave $leave) => LeaveResource::make($leave)->resolve($request));

        return ApiPayload::paginated($page);
    }

    public function statistics(Request $request)
    {
        return ApiPayload::send($this->query($request)->selectRaw('status, count(*) as records, sum(quantity) as quantity')
            ->groupBy('status')->orderBy('status')->get());
    }

    public function store(LeaveRequest $request)
    {
        $result = $this->service->submit($request->user(), $request->validated());
        $result['leaves'] = LeaveResource::collection($result['leaves'])->resolve($request);

        return ApiPayload::send($result, code: ($result['replayed'] ?? false) ? 200 : 201);
    }

    public function preview(LeaveRequest $request)
    {
        return ApiPayload::send($this->service->submit($request->user(), $request->validated(), true));
    }

    public function show(Request $request, Leave $leave)
    {
        $this->view($request, $leave);

        return ApiPayload::send(LeaveResource::make($leave->load('leaveType', 'leaveYear'))->resolve($request));
    }

    public function update(LeaveRequest $request, Leave $leave)
    {
        return ApiPayload::send(LeaveResource::make($this->service->edit($leave, $request->user(), $request->validated()))->resolve($request));
    }

    public function destroy(Request $request, Leave $leave)
    {
        abort_unless($this->access->ownsOrAdministers($request->user(), $leave), 404);
        abort(409, 'Submitted leave is retained for audit. Use cancellation.');
    }

    public function action(Request $request, Leave $leave, string $actionName)
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:2000'], 'remarks' => ['nullable', 'string', 'max:2000'],
            'override_reason' => ['nullable', 'string', 'max:2000'],
            'manager_id' => [in_array($actionName, ['assign-approver', 'legacy-assign'], true) ? 'required' : 'prohibited', 'integer', 'exists:users,id'],
            'status' => [$actionName === 'status' ? 'required' : 'prohibited', Rule::in(LeaveStatus::decisions())],
        ]);
        $actionName = match ($actionName) {
            'status' => (int) $data['status'] === LeaveStatus::Approved->value ? 'approve' : 'reject',
            'legacy-assign' => 'assign-approver',
            default => $actionName,
        };
        $data['reason'] ??= $data['remarks'] ?? null;

        return ApiPayload::send(LeaveResource::make($this->decisions->execute($leave, $request->user(), $actionName, $data))->resolve($request));
    }

    public function related(Request $request, Leave $leave, string $relation)
    {
        $this->view($request, $leave);

        return ApiPayload::paginated($leave->{$relation}()->latest('id')->paginate($this->perPage($request)));
    }

    public function attachment(Request $request, Leave $leave, ?string $attachment = null)
    {
        $this->view($request, $leave);
        $file = $leave->attachments()->when($attachment !== null, fn ($query) => $query->where('uuid', $attachment))->latest('id')->firstOrFail();
        $disk = Storage::disk(config('leave.attachment_disk'));
        abort_unless($disk->exists($file->path), 404, 'The attachment is unavailable.');

        return $disk->download($file->path, $file->filename, ['Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function applicationOptions(Request $request, ?Employee $employee = null)
    {
        $data = $request->validate(['employee' => ['nullable', 'integer', 'exists:employees,id'], 'date' => ['nullable', 'date_format:Y-m-d']]);
        $employee = $this->service->employee($request->user(), $employee?->id ?? ($data['employee'] ?? null));
        $date = $data['date'] ?? today()->toDateString();
        $policy = $this->policies->resolve($employee, $date);
        $birthday = $employee->dob ? CarbonImmutable::parse($employee->dob) : null;
        $year = (int) substr($date, 0, 4);
        $birthdayDate = $birthday && checkdate($birthday->month, $birthday->day, $year)
            ? $birthday->setYear($year)->toDateString() : null;
        $audience = app(LeaveCalendarService::class)->audience($employee, $date);
        $rules = $policy?->rules()->whereRelation('leaveType', 'status', true)
            ->when(! $request->user()->can('leave_type.admin_only'), fn ($query) => $query->where('admin_only', false))->with('leaveType')->get();

        return ApiPayload::send([
            'employee' => $employee->only(['uuid', 'fname', 'lname', 'employee_code']),
            'policy' => $policy?->only(['uuid', 'code', 'version', 'name']),
            'birthday' => $birthdayDate,
            'discretionary_holidays' => Holiday::where('applicable_to', $audience)->discretionary()
                ->whereBetween('date', ["{$year}-01-01", "{$year}-12-31"])->orderBy('date')->get(),
            'durations' => array_column(LeaveDuration::cases(), 'value'),
            'leave_types' => $rules?->map(fn (LeavePolicyRule $rule) => $rule->leaveType->toArray()
                + $rule->only(['allow_half_day', 'min_advance_notice', 'allow_emergency', 'reason_required', 'attachment_required', 'requires_quota'])) ?? [],
        ]);
    }

    public function warnings(Request $request, Leave $leave, LeaveReviewService $review)
    {
        $this->view($request, $leave);

        return ApiPayload::send($review->quotaWarnings($leave));
    }

    public function managers(Request $request, Leave $leave, LeaveReviewService $review)
    {
        $this->view($request, $leave);

        return ApiPayload::send($review->approvers($leave)->map(fn ($user) => $user->only(['uuid', 'name'])));
    }

    public function notify(Request $request, Leave $leave, LeaveReviewService $review, string $recipient)
    {
        $this->view($request, $leave);
        $stage = $this->decisions->stage($leave);
        abort_unless($stage && ($this->access->decide($request->user(), $leave, $stage) || $request->user()->can('leave.assign')), 403);
        if ($recipient === 'managers') {
            foreach ($review->approvers($leave) as $manager) {
                ActivityLog::dispatch(['message' => "Leave for {$leave->date} is awaiting review.", 'type' => 'leave',
                    'sender_id' => $request->user()->id, 'receiver_id' => $manager->id]);
            }
        } else {
            $this->decisions->notify($leave->employee, $request->user()->id, $leave, 'review reminder');
        }

        return ApiPayload::send();
    }

    private function view(Request $request, Leave $leave): void
    {
        abort_unless($this->access->view($request->user(), $leave), 404);
    }

    private function query(Request $request, string $view = 'all')
    {
        $filters = $request->validate([
            'employee_id' => ['nullable', 'integer'], 'leave_type_id' => ['nullable', 'integer'],
            'leave_year_id' => ['nullable', 'integer'], 'status' => ['nullable', Rule::enum(LeaveStatus::class)],
            'from' => ['nullable', 'date_format:Y-m-d'], 'until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $query = $this->access->visible($request->user(), $view === 'me', $view === 'manager');
        foreach (['employee_id', 'leave_type_id', 'leave_year_id', 'status'] as $column) {
            if (isset($filters[$column])) {
                $query->where($column, $filters[$column]);
            }
        }
        if (isset($filters['from'])) {
            $query->where('date', '>=', $filters['from']);
        }
        if (isset($filters['until'])) {
            $query->where('date', '<=', $filters['until']);
        }
        if (filled($filters['search'] ?? null)) {
            $query->whereRelation('employee', 'fname', 'ilike', '%'.$filters['search'].'%');
        }
        if ($view === 'queue') {
            $user = $request->user();
            $query->where('status', LeaveStatus::Pending->value)->whereHas('approvals', function ($query) use ($user) {
                $query->whereColumn('leave_approvals.revision', 'leaves.revision')->where('status', LeaveStatus::Pending->value)
                    ->whereNotNull('activated_at')->where(function ($stages) use ($user) {
                        $stages->whereRaw('false');
                        if ($user->can('leave.update_status')) {
                            $stages->orWhere('stage', 'hr')->orWhereNotNull('escalated_at');
                        }
                        if ($user->can('leave.manager_approve')) {
                            $stages->orWhere(fn ($manager) => $manager->where('stage', 'manager')->whereNull('escalated_at')
                                ->whereIn('leaves.id', app(LeaveReviewService::class)->forManager($user)->select('leaves.id')));
                        }
                    });
            })->where(function ($query) use ($user) {
                $query->where('employee_id', '!=', $user->employee?->id ?? 0)->orWhereRelation('leavePolicyRule', 'allow_self_approval', true);
            });
        }

        return $query;
    }

    private function perPage(Request $request): int
    {
        return min(100, max(1, $request->integer('per_page', 25)));
    }
}
