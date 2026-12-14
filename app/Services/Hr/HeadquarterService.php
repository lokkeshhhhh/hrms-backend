<?php

namespace App\Services\Hr;

use App\Models\Headquarter;
use App\Support\ApiPagination;
use App\Support\PostalAddress;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HeadquarterService
{
    /**
     * Pages headquarters for administration.
     */
    public function index(ApiPagination $page): LengthAwarePaginator
    {
        return Headquarter::withOccupancy()->forListing()->paginate($page->perPage, page: $page->page);
    }

    /**
     * Creates a headquarter from the submitted data.
     */
    public function store(array $data): Headquarter
    {
        return DB::transaction(function () use ($data) {
            $headquarter = Headquarter::create($this->attributes($data));
            $this->saveKeyPeople($headquarter, $data);

            return $headquarter->refresh();
        });
    }

    /**
     * Saves changes to the selected headquarter.
     */
    public function update(Headquarter $headquarter, array $data): Headquarter
    {
        return DB::transaction(function () use ($headquarter, $data) {
            $headquarter = Headquarter::withOccupancy()->lockForUpdate()->findOrFail($headquarter->id);
            $capacity = $data['capacity'] ?? null;
            if ($capacity !== null && $headquarter->primaryOnSiteEmployees()->count() > $capacity) {
                throw ValidationException::withMessages(['capacity' => 'The capacity cannot be lower than the number of on-site primary employees.']);
            }

            $headquarter->update($this->attributes($data));
            $this->saveKeyPeople($headquarter, $data);

            return $headquarter;
        });
    }

    /**
     * Pages working employees whose primary work location is the selected headquarter.
     */
    public function fetchFilledEmployees(Headquarter $headquarter, ApiPagination $page): LengthAwarePaginator
    {
        return $headquarter->priEmployee()->working()->with('designation:id,name')
            ->selectEmployeeFields(['id', 'fname', 'lname', 'email_address', 'employee_id', 'pri_country_code', 'pri_phone_number', 'is_wfh', 'sec_hq_id', 'designation_id'])
            ->orderBy('fname')->orderBy('id')->paginate($page->perPage, page: $page->page);
    }

    /**
     * Maps validated headquarter fields for persistence.
     */
    private function attributes(array $data): array
    {
        $data['address'] += PostalAddress::DEFAULTS;
        if (array_key_exists('latitude', $data) || array_key_exists('longitude', $data)) {
            $data += ['latitude' => null, 'longitude' => null];
        }

        return Arr::only($data, ['name', 'code', 'status', 'timezone', 'capacity', 'ip_address', 'address', 'latitude', 'longitude']);
    }

    /**
     * Creates or updates the headquarter's key contacts from complete rows in the submitted contact list.
     */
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
