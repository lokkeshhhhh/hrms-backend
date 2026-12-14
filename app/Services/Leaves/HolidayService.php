<?php

// * USE "./vendor/bin/pint app/Http/Controllers/HolidayController.php" for formatting. Always format before committing.

namespace App\Services\Leaves;

use App\Http\Requests\HolidayRequest;
use App\Models\Holiday;
use App\Models\User;
use App\Support\ApiPayload;
use Carbon\Carbon;

class HolidayService
{
    /**
     * Lists holiday calendar entries for the module overview.
     */
    public function index()
    {
        try {
            /** @var User $authUser */
            $authUser = auth()->user();
            abort_if($authUser->cannot('holiday_read'), 403, 'Unauthorized access.');
            $authUser->load('roles:id,name');
            if ($authUser->hasRole('admin')) {
                $holidays = Holiday::oldest('date')->get();
            } elseif ($authUser->hasRole('hr')) {
                $holidays = Holiday::forEmployee()->oldest('date')->get();
            } else {
                $startYear = date('m') >= 4 ? date('Y') : date('Y') - 1;
                $endYear = $startYear + 1;
                $startDate = $startYear.'-04-01';
                $endDate = $endYear.'-03-31';
                $holidays = Holiday::forEmployee()->where(function ($query) use ($startDate, $endDate) {
                    $query->whereBetween('date', [$startDate, $endDate]);
                })->oldest('date')->get();
            }

            return compact('holidays');
        } catch (\Throwable $th) {
            return ApiPayload::exception($th);
        }
    }

    /**
     * Returns an empty form payload for creating a holiday calendar entry.
     */
    public function create()
    {
        if (auth()->user()->cannot('holiday_create')) {
            return ApiPayload::result('error', 'Unauthorised access.');
        }

        return [];
    }

    /**
     * Creates a holiday calendar entry from the submitted data.
     */
    public function store(HolidayRequest $request)
    {
        try {
            /** @var User $authUser */
            $authUser = auth()->user();
            abort_if($authUser->cannot('holiday_create'), 403, 'Unauthorized action.');
            foreach ($request->applicable_to as $key => $applicableTo) {
                $applicableToValue = $authUser->hasRole('admin') ? $applicableTo : 1;
                // Those without admin role can only create holidays for employees.
                abort_if(Holiday::where('date', $request->date)->where('applicable_to', $applicableToValue)->exists(), 400, 'Another holiday on the same date exists for '.($applicableTo == 1 ? 'employee' : 'client').'.');
                $holiday = new Holiday;
                $holiday->occasion = $request->occasion;
                $holiday->date = $request->date;
                $holiday->is_discretionary = boolval($request->is_discretionary);
                $holiday->applicable_to = $applicableToValue;
                $holiday->save();
            }

            return ApiPayload::result('message', 'Holiday stored successfully.');
        } catch (\Throwable $th) {
            if (throwableStatusCode($th) === 400) {
                return ApiPayload::exception($th);
            }

            return ApiPayload::exception($th);
        }
    }

    /**
     * Loads the holiday calendar entry for editing.
     */
    public function edit($id)
    {
        try {
            abort_if(auth()->user()->cannot('holiday_update'), 403, 'Unauthorized access.');
            /** @var Holiday|null */
            $holiday = Holiday::where('id', $id)->first();
            abort_if(is_null($holiday), 404, 'Record not found.');

            return compact('holiday');
        } catch (\Throwable $th) {
            return ApiPayload::exception($th);
        }
    }

    /**
     * Saves changes to the selected holiday calendar entry.
     */
    public function update(HolidayRequest $request, $id)
    {
        try {
            abort_if(auth()->user()->cannot('holiday_update'), 403, 'Unauthorized action.');
            /** @var Holiday|null */
            $holiday = Holiday::where('id', $id)->first();
            abort_if(is_null($holiday), 404, 'Record not found.');
            abort_if(Holiday::where('date', $request->date)->where('id', '!=', $id)->exists(), 400, 'Another holiday on the same date exists.');
            $holiday->occasion = $request->occasion;
            $holiday->date = $request->date;
            $holiday->is_discretionary = $request->is_discretionary;
            $holiday->save();

            return ApiPayload::result('message', 'Holiday updated successfully.');
        } catch (\Throwable $th) {
            if (throwableStatusCode($th) === 400) {
                return ApiPayload::exception($th);
            }

            return ApiPayload::exception($th);
        }
    }

    /**
     * Removes the selected holiday calendar entry.
     */
    public function destroy($id)
    {
        try {
            /** @var User $authUser */
            $authUser = auth()->user();
            abort_if($authUser->cannot('holiday_delete'), 403, 'Unauthorized action.');
            /** @var Holiday|null */
            $holiday = Holiday::where('id', $id)->first();
            abort_if(is_null($holiday), 404, 'Record not found.');
            abort_if(! $authUser->hasRole('admin') && Carbon::parse($holiday->date)->isPast(), 400, 'Cannot delete a past holiday.');
            $holiday->delete();

            return ApiPayload::result('message', 'Holiday deleted successfully.');
        } catch (\Throwable $th) {
            return ApiPayload::exception($th);
        }
    }
}
