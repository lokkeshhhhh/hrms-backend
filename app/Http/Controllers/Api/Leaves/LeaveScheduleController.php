<?php

namespace App\Http\Controllers\Api\Leaves;

use App\Enums\Leaves\HolidayAudience;
use App\Http\Controllers\Controller;
use App\Models\LeaveWorkSchedule;
use App\Support\ApiPayload;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class LeaveScheduleController extends Controller
{
    public function index(Request $request)
    {
        return ApiPayload::paginated(LeaveWorkSchedule::query()
            ->when($request->input('employee_id'), fn ($query, $employee) => $query->where('employee_id', $employee))
            ->latest('effective_from')->orderBy('id')->paginate(min(100, max(1, $request->integer('per_page', 25)))));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'effective_from' => ['required', 'date_format:Y-m-d'],
            'effective_until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:effective_from'],
            'holiday_audience' => ['sometimes', Rule::enum(HolidayAudience::class)],
            'working_days' => ['required', 'array', 'list', 'between:1,7'],
            'working_days.*' => ['required', 'integer', 'distinct', 'between:1,7'],
        ]);
        $data['working_days_mask'] = array_sum(array_map(fn ($day) => 1 << ($day - 1), $data['working_days']));
        unset($data['working_days']);

        return ApiPayload::send(LeaveWorkSchedule::create($data)->refresh(), code: 201);
    }
}
