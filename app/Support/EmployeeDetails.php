<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;

final class EmployeeDetails
{
    public const NORMALIZED_GROUPS = ['organization_details', 'employment_details', 'payroll_details'];

    public const COLUMN_ALIASES = [
        'employee_id' => 'employee_code', 'email_address' => 'work_email', 'image' => 'profile_image',
        'pri_hq_id' => 'primary_hq_id', 'sec_hq_id' => 'secondary_hq_id',
        'probation_period' => 'probation_period_days', 'notice_period_duration' => 'notice_period_days',
        'pan' => 'pan_number', 'gst' => 'gst_number',
    ];

    public const EMPLOYMENT_DATES = [
        'joining_date', 'appointment_date', 'resignation_date', 'termination_date', 'resignation_acceptance_date', 'fnf_date', 'deboarding_date',
        'probation_end_date', 'confirmation_date', 'last_working_date',
    ];

    public const FIELDS = [
        'address' => [
            ...PostalAddress::LEGACY_KEYS,
            'address_line_1' => 'address_line_1', 'address_line_2' => 'address_line_2', 'address_line_3' => 'address_line_3',
            'area' => 'area', 'city' => 'city', 'state' => 'state', 'country' => 'country', 'postal_code' => 'postal_code',
        ],
        'contact_details' => [
            'pri_country_code' => 'primary_phone.country_code', 'pri_phone_number' => 'primary_phone.phone_number',
            'sec_country_code' => 'secondary_phone.country_code', 'sec_phone_number' => 'secondary_phone.phone_number',
            'personal_email' => 'personal_email',
        ],
        'bank_details' => [
            'bank_name' => 'bank_name', 'branch_name' => 'branch_name', 'account_number' => 'account_number',
            'ifsc_code' => 'ifsc_code', 'upi_id' => 'upi_id', 'account_holder_name' => 'account_holder_name',
        ],
        'emergency_contact_details' => [
            'emergency_contacts' => 'contacts',
            'emergency_contact_name' => 'contacts.0.name', 'emergency_contact_country_code' => 'contacts.0.country_code',
            'emergency_contact_number' => 'contacts.0.phone_number', 'emergency_contact_relation' => 'contacts.0.relation',
        ],
        'payroll_details' => ['ctc' => 'ctc', 'uan_number' => 'uan_number', 'esic_number' => 'esic_number'],
        'organization_details' => [
            'department_id' => 'department_id', 'sub_department_id' => 'sub_department_id',
            'designation_id' => 'designation_id', 'primary_hq_id' => 'primary_hq_id', 'secondary_hq_id' => 'secondary_hq_id',
            'people_manager' => 'people_manager_id', 'sub_manager_id' => 'sub_manager_id',
            'reporting_manager_id' => 'reporting_manager_id',
        ],
        'document_details' => [
            'doc_link_expiry_date' => 'doc_link_expiry_date', 'is_doc_link_expired' => 'is_doc_link_expired',
            'received_documents' => 'received_documents',
        ],
        'employment_details' => [
            'joining_date' => 'joining_date', 'is_probation' => 'is_probation', 'probation_period_days' => 'probation_period_days',
            'employment_type' => 'employment_type', 'probation_end_date' => 'probation_end_date', 'confirmation_date' => 'confirmation_date',
            'appointment_date' => 'appointment_date', 'resignation_date' => 'resignation_date', 'termination_date' => 'termination_date',
            'resignation_acceptance_date' => 'resignation_acceptance_date', 'notice_period_days' => 'notice_period_days',
            'fnf_date' => 'fnf_date', 'deboarding_date' => 'deboarding_date',
            'last_working_date' => 'last_working_date', 'separation_type' => 'separation_type', 'separation_reason' => 'separation_reason',
        ],
    ];

    /**
     * Finds the stored JSON field for a legacy flat employee detail name.
     */
    public static function location(string $field): ?array
    {
        foreach (self::FIELDS as $column => $fields) {
            if (! in_array($column, self::NORMALIZED_GROUPS, true) && isset($fields[$field])) {
                return [$column, $fields[$field]];
            }
        }

        return null;
    }

    /**
     * Resolves employee aliases and computed values to the actual columns required by a query.
     */
    public static function columns(array $fields): array
    {
        $derived = [
            'age' => 'dob', 'basic_salary' => 'ctc', 'people_manager' => 'people_manager_id',
            'is_suspended' => 'status', 'is_hidden' => 'status', 'exit_type' => 'status', 'exit_status' => 'status',
            ...self::COLUMN_ALIASES,
        ];

        return array_values(array_unique(array_map(fn ($field) => is_string($field)
            ? (self::location($field)[0] ?? $derived[$field] ?? $field)
            : $field, $fields), SORT_REGULAR));
    }

    /**
     * Validates that an active team and designation belong to the selected department and each other where required.
     */
    public static function organizationRules(int $departmentId, int $subDepartmentId, string $presence = 'required'): array
    {
        return [
            'department_id' => [$presence, 'integer', 'min:1', Rule::exists('departments', 'id')->withoutTrashed()->where('status', 1)],
            'sub_department_id' => [$presence, 'integer', 'min:1',
                Rule::exists('sub_departments', 'id')->withoutTrashed()->where('department_id', $departmentId)->where('status', 1)],
            'designation_id' => [$presence, 'integer', 'min:1',
                Rule::exists('designations', 'id')->withoutTrashed()->where('department_id', $departmentId)->where('status', 1)
                    ->where(fn (Builder $query) => $query->whereNull('sub_department_id')->orWhere('sub_department_id', $subDepartmentId))],
        ];
    }
}
