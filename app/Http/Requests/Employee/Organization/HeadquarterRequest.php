<?php

namespace App\Http\Requests\Employee\Organization;

use Illuminate\Foundation\Http\FormRequest;

final class HeadquarterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:191'],
            'capacity' => ['required', 'integer', 'between:0,2147483647'],
            'ipv4' => ['nullable', 'ip'],
            'address_line_1' => ['required', 'string', 'max:191'],
            'address_line_2' => ['nullable', 'string', 'max:191'],
            'pin_code' => ['required', 'integer', 'min:0'],
            'hq_area' => ['required', 'string', 'max:191'],
            'city' => ['required', 'string', 'max:191'],
            'state' => ['required', 'string', 'max:191'],
            'country' => ['required', 'string', 'max:191'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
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
