<?php

namespace App\Http\Requests\Employee;

use App\Enums\Employee\EmploymentType;
use App\Enums\Employee\MaritalStatus;
use App\Rules\EmployeePhoneNumber;
use App\Support\EmployeeDetails;
use App\Support\PostalAddress;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class EmployeeDetailsRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('address'))) {
            $input = $this->input();
            $input['address_line_1'] = $input['address'];
            unset($input['address']);
            $this->replace($input);
        }
        $aliases = EmployeeDetails::COLUMN_ALIASES + PostalAddress::LEGACY_KEYS + [
            'pri_headquarter_id' => 'primary_hq_id', 'sec_headquarter_id' => 'secondary_hq_id',
        ];
        foreach ($aliases as $old => $current) {
            if ($old === 'image' && ! $this->hasFile($current) && $this->hasFile($old)) {
                $this->files->set($current, $this->file($old));
                $this->convertedFiles = null;
            }
            if ($this->missing($current) && $this->has($old)) {
                $this->merge([$current => $this->input($old)]);
            }
        }
        foreach (EmployeeDetails::FIELDS as $column => $fields) {
            $group = $this->input($column);
            if (! is_array($group)) {
                continue;
            }
            if ($column === 'address' || in_array($column, EmployeeDetails::NORMALIZED_GROUPS, true)) {
                foreach ($aliases as $old => $current) {
                    if (array_key_exists($old, $group)) {
                        $group += [$current => $group[$old]];
                        unset($group[$old]);
                    }
                }
            }
            if ($column === 'emergency_contact_details' && array_key_exists('blood_group', $group)) {
                if ($this->missing('blood_group')) {
                    $this->merge(['blood_group' => $group['blood_group']]);
                }
                unset($group['blood_group']);
            }
            if ($column === 'contact_details') {
                foreach (['primary_phone', 'secondary_phone'] as $phone) {
                    if (is_array($group[$phone] ?? null) && array_key_exists('mobile_number', $group[$phone])) {
                        $group[$phone] += ['phone_number' => $group[$phone]['mobile_number']];
                        unset($group[$phone]['mobile_number']);
                    }
                }
            }
            $this->merge([$column => $group]);
            foreach ($this->fieldsForGroup($column, $fields) as $flat => $key) {
                if (data_has($group, $key) || ($column === 'contact_details'
                    && str_starts_with($key, 'secondary_phone.') && array_key_exists('secondary_phone', $group)
                    && $group['secondary_phone'] === null)) {
                    $this->merge([$flat => data_get($group, $key)]);
                }
            }
        }
        foreach (['pri_country_code', 'sec_country_code', 'emergency_contact_country_code'] as $field) {
            if ($this->has($field)) {
                $this->merge([$field => EmployeePhoneNumber::normalizeCountryCode($this->input($field))]);
            }
        }
        foreach (['pri_phone_number', 'sec_phone_number', 'emergency_contact_number'] as $field) {
            if (is_int($value = $this->input($field))) {
                $this->merge([$field => (string) $value]);
            }
        }
        if (is_array($contacts = $this->input('emergency_contacts'))) {
            foreach ($contacts as &$contact) {
                if (is_array($contact) && array_key_exists('country_code', $contact)) {
                    $contact['country_code'] = EmployeePhoneNumber::normalizeCountryCode($contact['country_code']);
                }
            }
            unset($contact);
            $this->merge(['emergency_contacts' => $contacts]);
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
                        'array:country_code,phone_number', 'required_array_keys:country_code,phone_number',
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
            if ((bool) $value !== ($this->integer('probation_period_days') > 0)) {
                $fail('The probation flag must match the probation period.');
            }
        }];
    }

    protected function phoneRules(): array
    {
        return [
            'pri_country_code' => ['required', 'string', 'regex:/^\+[1-9][0-9]{0,2}$/D'],
            'pri_phone_number' => ['required', 'string', new EmployeePhoneNumber('pri_country_code')],
            'sec_country_code' => ['nullable', 'required_with:sec_phone_number', 'string', 'regex:/^\+[1-9][0-9]{0,2}$/D'],
            'sec_phone_number' => ['nullable', 'required_with:sec_country_code', 'string', new EmployeePhoneNumber('sec_country_code')],
        ];
    }

    protected function personalInformationRules(): array
    {
        return [
            'blood_group' => 'sometimes|nullable|string|max:5',
            'nationality' => 'sometimes|nullable|string|max:100',
            'marital_status' => ['sometimes', 'nullable', Rule::enum(MaritalStatus::class)],
        ];
    }

    protected function employmentRules(): array
    {
        return [
            'employment_type' => ['sometimes', 'required', Rule::enum(EmploymentType::class)],
            'probation_end_date' => 'sometimes|nullable|date|after_or_equal:joining_date',
            'confirmation_date' => 'sometimes|nullable|date|after_or_equal:joining_date',
        ];
    }

    protected function normalizeLastWorkingDate(): void
    {
        if ($this->missing('last_working_date') && $this->has('deboarding_date')) {
            $this->merge(['last_working_date' => $this->input('deboarding_date')]);
        }
        $details = $this->input('employment_details');
        if (is_array($details) && array_key_exists('deboarding_date', $details)) {
            $details += ['last_working_date' => $details['deboarding_date']];
            unset($details['deboarding_date']);
            $this->merge(['employment_details' => $details]);
        }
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
            'emergency_contacts.*.country_code' => ['required', 'string', 'regex:/^\+[1-9][0-9]{0,2}$/D'],
            'emergency_contacts.*.phone_number' => ['required', 'string', new EmployeePhoneNumber],
            'emergency_contacts.*.relation' => 'required|string|max:191',
            'emergency_contact_name' => [$legacyRequired, 'nullable', 'string', 'max:191'],
            'emergency_contact_country_code' => [$legacyRequired, 'nullable', 'string', 'regex:/^\+[1-9][0-9]{0,2}$/D'],
            'emergency_contact_number' => [$legacyRequired, 'nullable', 'string', new EmployeePhoneNumber('emergency_contact_country_code')],
            'emergency_contact_relation' => [$legacyRequired, 'nullable', 'string', 'max:191'],
        ];
    }

    private function fieldsForGroup(string $column, array $fields): array
    {
        if ($column === 'emergency_contact_details') {
            // Accept the single-contact object used by existing clients.
            return array_map(fn ($path) => str_replace('contacts.0.', '', $path), $fields);
        }

        return $fields;
    }
}
