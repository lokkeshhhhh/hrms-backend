<?php

namespace App\Services\Leaves;

use App\Enums\Leaves\HolidayAudience;
use App\Http\Requests\HolidayRequest;
use App\Models\Holiday;
use App\Models\Leave;
use App\Support\ApiPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

final class HolidayService
{
    public function index(): array
    {
        $user = auth()->user();
        $data = request()->validate([
            'from' => ['nullable', 'date_format:Y-m-d'], 'until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'search' => ['nullable', 'string', 'max:100'], 'is_discretionary' => ['nullable', 'boolean'],
        ]);
        $holidays = Holiday::query()
            ->when($data['from'] ?? null, fn ($q, $from) => $q->where('date', '>=', $from))
            ->when($data['until'] ?? null, fn ($q, $until) => $q->where('date', '<=', $until))
            ->when($data['search'] ?? null, fn ($q, $search) => $q->where('occasion', 'ilike', "%{$search}%"))
            ->when(isset($data['is_discretionary']), fn ($q) => $q->where('is_discretionary', request()->boolean('is_discretionary')));
        if (! $user->can('leave.read_all')) {
            $audience = $user->employee ? app(LeaveCalendarService::class)->audience($user->employee, today()->toDateString()) : HolidayAudience::Employee->value;
            $holidays->where('applicable_to', $audience);
        }
        $page = $holidays->orderBy('date', request()->input('direction') === 'desc' ? 'desc' : 'asc')->orderBy('id')
            ->paginate(min(100, max(1, request()->integer('per_page', 25))));

        return [
            'holidays' => $page->items(),
            'pagination' => ['current_page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ];
    }

    public function store(HolidayRequest $request): JsonResponse
    {
        $data = $request->validated();
        DB::transaction(function () use ($data, $request) {
            // Serialize holiday writes, including insertion of a date with no existing rows.
            DB::statement('LOCK TABLE holidays IN SHARE ROW EXCLUSIVE MODE');
            foreach ($data['applicable_to'] as $audience) {
                $audience = HolidayAudience::from((int) $audience);
                $this->checkDuplicateDate($data['date'], $audience);
                Holiday::create([
                    'occasion' => $data['occasion'],
                    'date' => $data['date'],
                    'is_discretionary' => $request->boolean('is_discretionary'),
                    'applicable_to' => $audience->value,
                ]);
            }
        });

        return ApiPayload::send(message: 'Holiday stored successfully.');
    }

    public function update(HolidayRequest $request, int $id): JsonResponse
    {
        $data = $request->validated();
        DB::transaction(function () use ($request, $data, $id) {
            DB::statement('LOCK TABLE holidays IN SHARE ROW EXCLUSIVE MODE');
            $holiday = $this->editableHoliday($id);
            $this->checkDuplicateDate($data['date'], HolidayAudience::tryFrom((int) $holiday->applicable_to), $id);
            if ($holiday->date !== $data['date'] || $holiday->is_discretionary !== $request->boolean('is_discretionary')) {
                $this->assertUnused($holiday);
            }
            $holiday->update([
                'occasion' => $data['occasion'],
                'date' => $data['date'],
                'is_discretionary' => $request->boolean('is_discretionary'),
            ]);
        });

        return ApiPayload::send(message: 'Holiday updated successfully.');
    }

    public function destroy(int $id): JsonResponse
    {
        return DB::transaction(function () use ($id) {
            DB::statement('LOCK TABLE holidays IN SHARE ROW EXCLUSIVE MODE');
            $holiday = $this->editableHoliday($id);
            abort_if(! auth()->user()->can('leave.override') && $holiday->date < today()->toDateString(), 422, 'Cannot delete a past holiday.');
            $this->assertUnused($holiday);
            $holiday->deleteOrFail();

            return ApiPayload::send(message: 'Holiday deleted successfully.');
        });
    }

    private function editableHoliday(int $id): Holiday
    {
        $query = Holiday::query();
        if (! auth()->user()->can('leave.read_all')) {
            $query->forEmployee();
        }

        return $query->findOrFail($id);
    }

    private function assertUnused(Holiday $holiday): void
    {
        if (! $holiday->is_discretionary) {
            return;
        }
        $applications = Leave::where('date', $holiday->date)->whereIn('status', [1, 2])
            ->whereRelation('leavePolicyRule', 'restrict_discretionary_holidays', true)->with('employee');
        $calendar = app(LeaveCalendarService::class);
        abort_if($applications->lazyById()->contains(fn ($leave) => $calendar->audience($leave->employee, $leave->date) === $holiday->applicable_to),
            409, 'Resolve the active discretionary applications before changing this holiday.');
    }

    private function checkDuplicateDate(string $date, ?HolidayAudience $audience, ?int $except = null): void
    {
        $query = Holiday::where('date', $date)->where('applicable_to', $audience?->value);
        if ($except !== null) {
            $query->whereKeyNot($except);
        }
        abort_if($query->exists(), 409, 'Another holiday for this date and calendar already exists.');
    }
}
