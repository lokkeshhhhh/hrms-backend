<?php

namespace App\Http\Requests\Employee\Organization;

use App\Enums\Employee\HeadquarterStatus;
use App\Models\Headquarter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class HeadquarterRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // Existing clients can send a flat address while the API stores one address object.
        if ($this->missing('address') && $this->has('address_line_1')) {
            $postalCode = $this->input('pin_code');
            $this->merge(['address' => [
                'address_line_1' => $this->input('address_line_1'),
                'address_line_2' => $this->input('address_line_2'),
                'postal_code' => is_int($postalCode) ? (string) $postalCode : $postalCode,
                'area' => $this->input('hq_area'),
                'city' => $this->input('city'),
                'state' => $this->input('state'),
                'country' => $this->input('country'),
            ]]);
        }

        if ($this->missing('ip_address') && $this->has('ipv4')) {
            $this->merge(['ip_address' => $this->input('ipv4')]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:191'],
            'code' => ['nullable', 'string', 'max:50', Rule::unique(Headquarter::class, 'code')->ignore($this->route('headquarter'))],
            'status' => ['sometimes', 'integer', Rule::enum(HeadquarterStatus::class)],
            'timezone' => ['sometimes', 'required', 'string', 'max:64', 'timezone'],
            'capacity' => ['nullable', 'integer', 'between:0,2147483647'],
            'ip_address' => ['nullable', 'ip'],
            'address' => ['required', 'array:address_line_1,address_line_2,postal_code,area,city,state,country'],
            'address.address_line_1' => ['required', 'string', 'max:191'],
            'address.address_line_2' => ['nullable', 'string', 'max:191'],
            'address.postal_code' => ['required', 'string', 'max:191'],
            'address.area' => ['required', 'string', 'max:191'],
            'address.city' => ['required', 'string', 'max:191'],
            'address.state' => ['required', 'string', 'max:191'],
            'address.country' => ['required', 'string', 'max:191'],
            'latitude' => ['required_with:longitude', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['required_with:latitude', 'nullable', 'numeric', 'between:-180,180'],
            'names' => ['required', 'array', 'list'],
            'names.0' => ['required'],
            'names.*' => ['nullable', 'string', 'max:191'],
            'phones' => ['required', 'array', 'list'],
            'phones.0' => ['required'],
            'phones.*' => ['nullable', 'digits_between:9,12'],
            'emails' => ['required', 'array', 'list'],
            'emails.0' => ['required'],
            'emails.*' => ['nullable', 'email', 'max:191'],
            'designations' => ['required', 'array', 'list'],
            'designations.0' => ['required'],
            'designations.*' => ['nullable', 'string', 'max:191'],
            'country_codes' => ['required', 'array', 'list'],
            'country_codes.0' => ['required'],
            'country_codes.*' => ['nullable', 'integer', 'between:1,99999'],
            'keyperson_ids' => ['sometimes', 'array', 'list'],
            'keyperson_ids.*' => ['nullable', 'integer', 'min:1', 'distinct'],
        ];
    }
}
