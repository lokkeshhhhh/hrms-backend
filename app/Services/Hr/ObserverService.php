<?php

namespace App\Services\Hr;

use App\Enums\ObserverModel;
use App\Models\ObserverLog;
use App\Support\ApiPayload;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ObserverService
{
    /**
     * Lists the model types available in the change log.
     */
    private function getObserverModels()
    {
        $models = collect(ObserverModel::cases())->mapWithKeys(fn ($case) => [(string) $case->value => $case->label()])->toArray();

        return $models;
    }

    /**
     * Lists model change logs for the module overview.
     */
    public function index()
    {
        try {
            $start = now()->subDays(7);
            $end = now();
            $observerLogs = ObserverLog::with(['user:id,name', 'user.employee:id,fname,mname,lname,employee_code,user_id'])->whereBetween('created_at', [$start, $end])->get();

            return ['observerLogs' => $observerLogs, 'start' => $start->format('Y-m-d'), 'end' => $end->format('Y-m-d'), 'models' => $this->getObserverModels(), 'model' => 'all'];
        } catch (\Throwable $th) {
            return ApiPayload::exception($th);
        }
    }

    /**
     * Returns model change logs using the submitted filters.
     */
    public function filter(Request $request)
    {
        $request->validate(['start' => ['required', 'date'], 'end' => ['required', 'date', 'after_or_equal:start'], 'model' => ['required', function ($attribute, $value, $fail) {
            if ($value === 'all') {
                return;
            }
            if (! ObserverModel::tryFrom((int) $value)) {
                $fail('The selected model is invalid.');
            }
        }]]);
        try {
            $start = Carbon::parse($request->start)->startOfDay();
            $end = Carbon::parse($request->end)->endOfDay();
            $observerLogs = ObserverLog::query();
            if ($request->model != 'all') {
                $observerLogs = $observerLogs->where('model_type', $request->model);
            }
            $observerLogs = $observerLogs->whereBetween('created_at', [$start, $end])->with(['user:id,name', 'user.employee:id,fname,mname,lname,employee_code,user_id'])->get();

            return ['observerLogs' => $observerLogs, 'start' => $start->format('Y-m-d'), 'end' => $end->format('Y-m-d'), 'models' => $this->getObserverModels(), 'model' => $request->model];
        } catch (\Throwable $th) {
            return ApiPayload::exception($th);
        }
    }
}
