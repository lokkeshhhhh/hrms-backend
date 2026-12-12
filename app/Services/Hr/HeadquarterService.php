<?php

namespace App\Services\Hr;

use App\Models\Country;
use App\Models\Headquarter;
use App\Support\ApiPagination;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HeadquarterService
{
    public function index(ApiPagination $page): LengthAwarePaginator
    {
        return Headquarter::withOccupancy()->forListing()->paginate($page->perPage, page: $page->page);
    }

    public function create(): array
    {
        return ['countryPhoneCodes' => Country::whereNotNull('phonecode')->distinct()->orderBy('phonecode')->pluck('phonecode')];
    }

    public function store(array $data): Headquarter
    {
        return DB::transaction(function () use ($data) {
            $headquarter = Headquarter::create($this->attributes($data));
            $this->saveKeyPeople($headquarter, $data);

            return $headquarter;
        });
    }

    public function edit(Headquarter $headquarter): array
    {
        $keyPeople = $headquarter->keyEmployee()->orderBy('id')->limit(3)->get();
        $keyPersonArray = array_pad($keyPeople->all(), 3, null);
        [$keyPerson1, $keyPerson2, $keyPerson3] = $keyPersonArray;

        return $this->create() + compact('headquarter', 'keyPersonArray', 'keyPerson1', 'keyPerson2', 'keyPerson3');
    }

    public function update(Headquarter $headquarter, array $data): Headquarter
    {
        return DB::transaction(function () use ($headquarter, $data) {
            $headquarter = Headquarter::withOccupancy()->lockForUpdate()->findOrFail($headquarter->id);
            if ($headquarter->priEmployees > $data['capacity']) {
                throw ValidationException::withMessages(['capacity' => 'The capacity cannot be lower than the number of on-site primary employees.']);
            }

            $headquarter->update($this->attributes($data));
            $this->saveKeyPeople($headquarter, $data);

            return $headquarter;
        });
    }

    public function fetchFilledEmployees(Headquarter $headquarter, ApiPagination $page): LengthAwarePaginator
    {
        return $headquarter->priEmployee()->working()->with('designation:id,name')
            ->selectEmployeeFields(['id', 'fname', 'lname', 'email_address', 'employee_id', 'pri_country_code', 'pri_phone_number', 'is_wfh', 'sec_hq_id', 'designation_id'])
            ->orderBy('fname')->orderBy('id')->paginate($page->perPage, page: $page->page);
    }

    private function attributes(array $data): array
    {
        return Arr::only($data, ['name', 'capacity', 'address_line_1', 'city', 'state', 'country']) + [
            'ipv4' => $data['ipv4'] ?? null,
            'address_line_2' => $data['address_line_2'] ?? null,
            'pin' => $data['pin_code'],
            'area' => $data['hq_area'],
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
        ];
    }

    private function saveKeyPeople(Headquarter $headquarter, array $data): void
    {
        foreach ($data['names'] as $index => $name) {
            $person = [
                'name' => $name,
                'email' => $data['emails'][$index] ?? null,
                'country_code' => $data['country_codes'][$index] ?? null,
                'phone' => $data['phones'][$index] ?? null,
                'designation' => $data['designations'][$index] ?? null,
            ];
            if (in_array(null, $person, true)) {
                continue;
            }

            $id = $data['keyperson_ids'][$index] ?? null;
            if ($id === null) {
                $headquarter->keyEmployee()->create($person);
            } else {
                $headquarter->keyEmployee()->findOrFail($id)->update($person);
            }
        }
    }
}
