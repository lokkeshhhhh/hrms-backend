<?php

namespace App\Services\Hr;

use App\Models\Country;
use App\Models\Employee;
use App\Models\Headquarter;
use App\Models\HeadquarterKeyPerson;
use App\Support\ApiPayload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HeadquarterService
{
    public function index()
    {
        $headquarters = Headquarter::withCount(['priEmployee as priEmployees' => function ($query) {
            $query->where([['is_wfh', 0], ['status', 1]]);
        }, 'priEmployee as wfhEmployees' => function ($query) {
            $query->where([['is_wfh', 1], ['status', 1]]);
        }])->get();

        return compact('headquarters');
    }

    public function create()
    {
        $countryPhoneCodes = Country::whereNotNull('phonecode')->distinct()->pluck('phonecode')->sort();

        return compact('countryPhoneCodes');
    }

    public function store(Request $request)
    {
        $request->validate(['name' => 'required|max:191', 'capacity' => 'required|numeric', 'ipv4' => 'nullable|ipv4', 'address_line_1' => 'required|max:191', 'pin_code' => 'required|numeric', 'hq_area' => 'required', 'city' => 'required', 'state' => 'required', 'country' => 'required', 'names.*' => 'nullable|string|max:191', 'phones.*' => 'nullable|numeric|min_digits:9|max_digits:12', 'emails.*' => 'nullable|email', 'designations.*' => 'nullable|string|max:191']);
        try {
            DB::beginTransaction();
            $headquarter = new Headquarter;
            $headquarter->name = $request->name;
            $headquarter->capacity = $request->capacity;
            $headquarter->ipv4 = $request->ipv4;
            $headquarter->address_line_1 = $request->address_line_1;
            $headquarter->address_line_2 = $request->address_line_2;
            $headquarter->pin = $request->pin_code;
            $headquarter->area = $request->hq_area;
            $headquarter->city = $request->city;
            $headquarter->state = $request->state;
            $headquarter->country = $request->country;
            $headquarter->latitude = $request->latitude;
            $headquarter->longitude = $request->longitude;
            if (empty($request->names[0]) || empty($request->emails[0]) || empty($request->country_codes[0]) || empty($request->phones[0]) || empty($request->designations[0])) {
                throw new \Exception('Enter key person 1 properly.');
            }
            if ($headquarter->save()) {
                for ($i = 0; $i < count($request->names); $i++) {
                    if (! ($request->names[$i] && $request->emails[$i] && $request->country_codes[$i] && $request->phones[$i] && $request->designations[$i])) {
                        continue;
                    }
                    $newHqPerson = new HeadquarterKeyPerson;
                    $newHqPerson->hq_id = $headquarter->id;
                    $newHqPerson->name = $request->names[$i];
                    $newHqPerson->email = $request->emails[$i];
                    $newHqPerson->country_code = $request->country_codes[$i];
                    $newHqPerson->phone = $request->phones[$i];
                    $newHqPerson->designation = $request->designations[$i];
                    $newHqPerson->save();
                }
                DB::commit();

                return ApiPayload::result('success', 'Success.');
            }
        } catch (\Throwable $th) {
            DB::rollBack();

            return ApiPayload::exception($th);
        }
    }

    public function edit($id)
    {
        $countryPhoneCodes = Country::whereNotNull('phonecode')->distinct()->pluck('phonecode')->sort();
        $headquarter = Headquarter::where('id', $id)->first();
        $keyPersons = HeadquarterKeyPerson::where('hq_id', $headquarter->id)->get();
        if (count($keyPersons) === 3) {
            $keyPerson1 = $keyPersons[0];
            $keyPerson2 = $keyPersons[1];
            $keyPerson3 = $keyPersons[2];
        } elseif (count($keyPersons) === 2) {
            $keyPerson1 = $keyPersons[0];
            $keyPerson2 = $keyPersons[1];
            $keyPerson3 = null;
        } else {
            $keyPerson1 = $keyPersons[0];
            $keyPerson2 = null;
            $keyPerson3 = null;
        }
        $keyPersonArray = [$keyPerson1, $keyPerson2, $keyPerson3];

        return compact('countryPhoneCodes', 'headquarter', 'keyPerson1', 'keyPerson2', 'keyPerson3', 'keyPersonArray');
    }

    public function update(Request $request, $id)
    {
        $request->validate(['name' => 'required|max:191', 'capacity' => 'required|numeric', 'ipv4' => 'nullable|ipv4', 'address_line_1' => 'required|max:191', 'pin_code' => 'required|numeric', 'hq_area' => 'required', 'city' => 'required', 'state' => 'required', 'country' => 'required', 'names.*' => 'nullable|string|max:191', 'phones.*' => 'nullable|numeric|min_digits:9|max_digits:12', 'emails.*' => 'nullable|email', 'designations.*' => 'nullable|string|max:191']);
        try {
            DB::beginTransaction();
            $headquarter = Headquarter::where('id', $id)->withCount(['priEmployee as priEmployees' => function ($query) {
                $query->where([['is_wfh', 0], ['status', 1]]);
            }])->first();
            if ($headquarter->priEmployees > $request->capacity) {
                throw new \Exception('The capacity cannot be less than the current number of primary employees ('.$headquarter->priEmployees.').');
            }
            $headquarter->name = $request->name;
            $headquarter->capacity = $request->capacity;
            $headquarter->ipv4 = $request->ipv4;
            $headquarter->address_line_1 = $request->address_line_1;
            $headquarter->address_line_2 = $request->address_line_2;
            $headquarter->pin = $request->pin_code;
            $headquarter->area = $request->hq_area;
            $headquarter->city = $request->city;
            $headquarter->state = $request->state;
            $headquarter->country = $request->country;
            $headquarter->latitude = $request->latitude;
            $headquarter->longitude = $request->longitude;
            $headquarter->update();
            if (empty($request->names[0]) || empty($request->emails[0]) || empty($request->country_codes[0]) || empty($request->phones[0]) || empty($request->designations[0])) {
                throw new \Exception('Enter key person 1 properly.');
            }
            for ($i = 0; $i < count($request->names); $i++) {
                if (! ($request->names[$i] && $request->emails[$i] && $request->country_codes[$i] && $request->phones[$i] && $request->designations[$i])) {
                    continue;
                }
                $existingHqPerson = HeadquarterKeyPerson::where('id', $request->keyperson_ids[$i])->first();
                if ($existingHqPerson) {
                    $existingHqPerson->hq_id = $headquarter->id;
                    $existingHqPerson->name = $request->names[$i];
                    $existingHqPerson->email = $request->emails[$i];
                    $existingHqPerson->country_code = $request->country_codes[$i];
                    $existingHqPerson->phone = $request->phones[$i];
                    $existingHqPerson->designation = $request->designations[$i];
                    $existingHqPerson->update();
                } else {
                    $newHqPerson = new HeadquarterKeyPerson;
                    $newHqPerson->hq_id = $headquarter->id;
                    $newHqPerson->name = $request->names[$i];
                    $newHqPerson->email = $request->emails[$i];
                    $newHqPerson->country_code = $request->country_codes[$i];
                    $newHqPerson->phone = $request->phones[$i];
                    $newHqPerson->designation = $request->designations[$i];
                    $newHqPerson->save();
                }
            }
            DB::commit();

            return ApiPayload::result('success', 'Success.');
        } catch (\Throwable $th) {
            DB::rollBack();

            return ApiPayload::exception($th);
        }
    }

    public function destroy(Request $request)
    {
        try {
            $headquarter = Headquarter::where('id', $request->delete_hq_id)->first();
            $keyPersons = HeadquarterKeyPerson::where('hq_id', $headquarter->id)->get();
            foreach ($keyPersons as $keyPerson) {
                $keyPerson->delete();
            }
            $headquarter->delete();

            return ApiPayload::result('success', 'Success.');
        } catch (\Throwable $th) {
            return ApiPayload::result('error', 'An error occurred while delating the HQ. Please try again.');
        }
    }

    public function fetchFilledEmployees(Request $request)
    {
        $employees = Employee::where('status', 1)->where('pri_hq_id', $request->hqId)->with('designation:id,name')->select(['id', 'fname', 'lname', 'email_address', 'employee_id', 'pri_country_code', 'pri_phone_number', 'is_wfh', 'sec_hq_id', 'designation_id'])->oldest('fname')->get();
        $headquarter = Headquarter::where('id', $request->hqId)->value('name');

        return response()->json(['employees' => $employees, 'headquarter' => $headquarter]);
    }
}
