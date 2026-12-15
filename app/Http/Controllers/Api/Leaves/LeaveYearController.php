<?php

namespace App\Http\Controllers\Api\Leaves;

use App\Enums\Leaves\LeaveCalendar;
use App\Http\Controllers\Controller;
use App\Models\Leave;
use App\Models\LeaveCycleRun;
use App\Models\LeaveYear;
use App\Services\Leaves\LeaveSettlementService;
use App\Support\ApiPayload;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class LeaveYearController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['calendar' => ['nullable', Rule::enum(LeaveCalendar::class)], 'date' => ['nullable', 'date_format:Y-m-d']]);

        return ApiPayload::paginated(LeaveYear::query()
            ->when($filters['calendar'] ?? null, fn ($q, $calendar) => $q->where('calendar', $calendar))
            ->when($filters['date'] ?? null, fn ($q, $date) => $q->where('starts_on', '<=', $date)->where('ends_on', '>=', $date))
            ->orderBy('starts_on', $request->input('direction') === 'asc' ? 'asc' : 'desc')->orderBy('id')
            ->paginate(min(100, max(1, $request->integer('per_page', 25)))));
    }

    public function store(Request $request)
    {
        return ApiPayload::send(LeaveYear::create($this->attributes($request)), code: 201);
    }

    public function show(LeaveYear $year)
    {
        return ApiPayload::send($year);
    }

    public function update(Request $request, LeaveYear $year)
    {
        $year = DB::transaction(function () use ($year, $request) {
            $year = LeaveYear::lockForUpdate()->findOrFail($year->id);
            abort_if($year->closed_at || $year->quotas()->exists() || Leave::where('leave_year_id', $year->id)->exists(), 409, 'This cycle already has history.');
            $year->update($this->attributes($request, $year));

            return $year;
        });

        return ApiPayload::send($year);
    }

    public function destroy(LeaveYear $year)
    {
        DB::transaction(function () use ($year) {
            $year = LeaveYear::lockForUpdate()->findOrFail($year->id);
            abort_if($year->closed_at, 409, 'A closed cycle is retained for audit.');
            $year->deleteOrFail();
        });

        return response()->noContent();
    }

    public function preview(Request $request, LeaveYear $year, LeaveSettlementService $settlement)
    {
        return ApiPayload::paginated($settlement->preview($year, $request->boolean('encash')));
    }

    public function execute(Request $request, LeaveYear $year, LeaveSettlementService $settlement)
    {
        $request->validate(['encash' => ['sometimes', 'boolean']]);

        return ApiPayload::send($settlement->execute($year, $request->boolean('encash'), $request->user()->id));
    }

    public function runs(Request $request, LeaveYear $year)
    {
        return ApiPayload::paginated(LeaveCycleRun::where('leave_year_id', $year->id)->where('kind', 'settlement')
            ->latest('id')->paginate(min(100, max(1, $request->integer('per_page', 25)))));
    }

    private function attributes(Request $request, ?LeaveYear $year = null): array
    {
        $data = $request->validate([
            'calendar' => [$year ? 'sometimes' : 'required', Rule::enum(LeaveCalendar::class)],
            'starts_on' => [$year ? 'sometimes' : 'required', 'date_format:Y-m-d'],
        ]);
        $start = CarbonImmutable::parse($data['starts_on'] ?? $year->starts_on);
        $calendar = $data['calendar'] ?? $year->calendar->value;
        abort_unless(checkdate($start->month, $start->day, 2001) && ($calendar !== 'calendar' || ($start->month === 1 && $start->day === 1)),
            422, 'Enter a recurring annual start date.');

        return ['calendar' => $calendar, 'start_month' => $start->month, 'start_day' => $start->day,
            'starts_on' => $start->toDateString(), 'ends_on' => $start->addYear()->subDay()->toDateString()];
    }
}
