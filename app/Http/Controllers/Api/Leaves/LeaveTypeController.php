<?php

namespace App\Http\Controllers\Api\Leaves;

use App\Http\Controllers\Controller;
use App\Models\LeaveType;
use App\Support\ApiPayload;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class LeaveTypeController extends Controller
{
    public function index(Request $request)
    {
        return ApiPayload::paginated(LeaveType::query()
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'ilike', '%'.$request->string('search').'%'))
            ->when($request->has('active'), fn ($q) => $q->where('status', $request->boolean('active')))
            ->orderBy('name', $request->input('direction') === 'desc' ? 'desc' : 'asc')
            ->paginate(min(100, max(1, $request->integer('per_page', 25)))));
    }

    public function show(LeaveType $leaveType)
    {
        return ApiPayload::send($leaveType);
    }

    public function store(Request $request)
    {
        return ApiPayload::send(LeaveType::create($this->validateType($request)), code: 201);
    }

    public function update(Request $request, LeaveType $leaveType)
    {
        $leaveType->update($this->validateType($request, $leaveType));

        return ApiPayload::send($leaveType);
    }

    public function destroy(LeaveType $leaveType)
    {
        $leaveType->update(['status' => false]);

        return ApiPayload::send($leaveType);
    }

    private function validateType(Request $request, ?LeaveType $type = null): array
    {
        return $request->validate([
            'name' => [$type ? 'sometimes' : 'required', 'string', 'max:150', Rule::unique('leave_types')->ignore($type?->id)],
            'code' => [$type ? 'prohibited' : 'required', 'regex:/^[a-z][a-z0-9_]*$/D', 'max:64', 'unique:leave_types,code'],
            'category' => ['sometimes', Rule::in(['paid', 'unpaid', 'work', 'special'])],
            'status' => ['sometimes', 'boolean'],
        ]);
    }
}
