<?php

namespace App\Http\Requests\Employee;

use App\Support\EmployeeDetails;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class EmployeeDetailsRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('address'))) {
            $input = $this->input();
            $input['address_line_one'] = $input['address'];
            unset($input['address']);
            $this->replace($input);
        }
        foreach (EmployeeDetails::FIELDS as $column => $fields) {
            $group = $this->input($column);
            if (! is_array($group)) {
                continue;
            }
            foreach ($this->fieldsForGroup($column, $fields) as $flat => $key) {
                if (data_has($group, $key) || ($column === 'contact_details'
                    && str_starts_with($key, 'secondary_phone.') && array_key_exists('secondary_phone', $group)
                    && $group['secondary_phone'] === null)) {
                    $this->merge([$flat => data_get($group, $key)]);
                }
            }
        }
    }

    protected function validationRules(): array
    {
        $rules = parent::validationRules();
        foreach (EmployeeDetails::FIELDS as $column => $fields) {
            $allowed = array_intersect_key($this->fieldsForGroup($column, $fields), $rules);
            $keys = array_unique(array_map(fn (string $path) => explode('.', $path)[0], $allowed));
            $rules[$column] = $keys === [] ? ['prohibited'] : ['sometimes', 'array:'.implode(',', $keys)];
            if ($column === 'contact_details') {
                foreach (array_intersect($keys, ['primary_phone', 'secondary_phone']) as $phone) {
                    $rules["$column.$phone"] = [
                        'sometimes', $phone === 'secondary_phone' ? 'nullable' : 'required',
                        'array:country_code,mobile_number', 'required_array_keys:country_code,mobile_number',
                    ];
                }
            }
        }

        return $rules;
    }

    public function validated($key = null, $default = null)
    {
        $data = parent::validated();
        foreach (array_keys(EmployeeDetails::FIELDS) as $column) {
            unset($data[$column]);
        }

        if (array_key_exists('emergency_contacts', $data)) {
            // A complete contact list replaces the list. Legacy fields edit only the first contact.
            unset($data['emergency_contact_name'], $data['emergency_contact_country_code'],
                $data['emergency_contact_number'], $data['emergency_contact_relation']);
        }

        return data_get($data, $key, $default);
    }

    protected function probationFlagRules(): array
    {
        return ['sometimes', 'boolean', function (string $attribute, mixed $value, Closure $fail) {
            if ((bool) $value !== ($this->integer('probation_period') > 0)) {
                $fail('The probation flag must match the probation period.');
            }
        }];
    }

    protected function emergencyContactRules(bool $required): array
    {
        $legacyRequired = Rule::requiredIf(! $this->has('emergency_contacts') && ($required || $this->anyFilled([
            'emergency_contact_name', 'emergency_contact_country_code', 'emergency_contact_number', 'emergency_contact_relation',
        ])));

        return [
            'emergency_contacts' => 'sometimes|array|list|max:5',
            'emergency_contacts.*' => 'required|array:name,country_code,phone_number,relation',
            'emergency_contacts.*.name' => 'required|string|max:191',
            'emergency_contacts.*.country_code' => 'required|string|digits_between:1,5',
            'emergency_contacts.*.phone_number' => 'required|string|digits_between:10,20',
            'emergency_contacts.*.relation' => 'required|string|max:191',
            'emergency_contact_name' => [$legacyRequired, 'nullable', 'string', 'max:191'],
            'emergency_contact_country_code' => [$legacyRequired, 'nullable', 'digits_between:1,5'],
            'emergency_contact_number' => [$legacyRequired, 'nullable', 'digits_between:10,20'],
            'emergency_contact_relation' => [$legacyRequired, 'nullable', 'string', 'max:191'],
        ];
    }

    private function fieldsForGroup(string $column, array $fields): array
    {
        if ($column === 'emergency_contact_details') {
            // Accept the single-contact object used by existing clients.
            return array_map(fn ($path) => str_replace('contacts.0.', '', $path), $fields);
        }
        if ($column === 'organization_details' && $this instanceof AdditionalWorkDetailRequest) {
            unset($fields['pri_hq_id'], $fields['sec_hq_id']);
            $fields += ['pri_headquarter_id' => 'pri_hq_id', 'sec_headquarter_id' => 'sec_hq_id'];
        }

        return $fields;
    }
}
