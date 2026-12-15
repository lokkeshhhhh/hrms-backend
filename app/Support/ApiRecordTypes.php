<?php

namespace App\Support;

final class ApiRecordTypes
{
    public const RELATION_FIELDS = [
        'employee_id' => 'employees', 'available_for_employee' => 'employees',
        'user_id' => 'users', 'reporting_manager_id' => 'users', 'sub_manager_id' => 'users',
        'people_manager_id' => 'users', 'people_manager' => 'users', 'requested_by' => 'users',
        'action_by' => 'users', 'actioned_by' => 'users', 'physically_received_by' => 'users',
        'causer_id' => 'users',
        'role_id' => 'roles', 'permission_id' => 'permissions', 'country_id' => 'countries',
        'department_id' => 'departments', 'previous_department_id' => 'departments',
        'sub_department_id' => 'sub_departments', 'previous_sub_department_id' => 'sub_departments',
        'designation_id' => 'designations', 'previous_designation_id' => 'designations',
        'primary_hq_id' => 'headquarters', 'secondary_hq_id' => 'headquarters', 'hq_id' => 'headquarters',
        'pri_hq_id' => 'headquarters', 'sec_hq_id' => 'headquarters',
        'pri_headquarter_id' => 'headquarters', 'sec_headquarter_id' => 'headquarters', 'delete_hq_id' => 'headquarters',
        'employee_document_type_id' => 'employee_document_types',
        'employee_document_request_id' => 'employee_document_requests',
        'submission_id' => 'employee_documents', 'document_fields' => 'employee_document_types',
        'keyperson_ids' => 'headquarter_key_persons',
        'order_id' => 'dropdowns', 'dropdown_id' => 'dropdowns', 'created_by' => 'users',
        'leave_id' => 'leaves', 'leave_type_id' => 'leave_types', 'rejection_leave_type_id' => 'leave_types',
        'employee_ids' => 'employees', 'leave_year_id' => 'leave_years', 'leave_quota_id' => 'leave_quotas',
        'leave_policy_id' => 'leave_policies', 'leave_policy_rule_id' => 'leave_policy_rules',
        'leave_policy_assignment_id' => 'leave_policy_assignments', 'leave_cycle_run_id' => 'leave_cycle_runs',
        'reversal_of_id' => 'leave_logs', 'converted_from_id' => 'leaves', 'applicant_id' => 'users',
        'actor_id' => 'users', 'assigned_by' => 'users',

        'manager_id' => 'users', 'assigner_id' => 'users', 'assigned_to' => 'users', 'given_by' => 'users',
        'asset_stock_id' => 'asset_stocks', 'asset_type_id' => 'asset_types',
        'salary_bifurcation_master_id' => 'salary_bifurcation_masters',
    ];

    public const RELATION_OBJECTS = [
        'employee' => 'employees', 'employees' => 'employees', 'employee_detail' => 'employees',
        'user' => 'users', 'users' => 'users', 'people_manager' => 'users',
        'reporting_manager' => 'users', 'sub_manager' => 'users', 'causer' => 'users',
        'role' => 'roles', 'roles' => 'roles', 'permission' => 'permissions', 'permissions' => 'permissions',
        'action_by_user' => 'users',
        'department' => 'departments', 'departments' => 'departments', 'previous_department' => 'departments',
        'sub_department' => 'sub_departments', 'sub_departments' => 'sub_departments',
        'previous_sub_department' => 'sub_departments',
        'designation' => 'designations', 'designations' => 'designations', 'previous_designation' => 'designations',
        'headquarter' => 'headquarters', 'primary_headquarter' => 'headquarters', 'secondary_headquarter' => 'headquarters',
        'key_employee' => 'headquarter_key_persons',
        'document_type' => 'employee_document_types', 'employee_document_type' => 'employee_document_types',
        'employee_documents' => 'employee_document_requests', 'document_requests' => 'employee_document_requests',
        'latest_submission' => 'employee_documents', 'submissions' => 'employee_documents',
        'career_history' => 'career_histories', 'employee_career' => 'career_histories',
        'dropdown' => 'dropdowns', 'order' => 'dropdowns',
        'leave' => 'leaves', 'leaves' => 'leaves', 'pending_leaves' => 'leaves', 'approved_leaves' => 'leaves',
        'rejected_leaves' => 'leaves', 'cancelled_leaves' => 'leaves', 'upcoming_leaves' => 'leaves',
        'leave_type' => 'leave_types', 'leave_types' => 'leave_types', 'assignable_leave_types' => 'leave_types',
        'leave_approval' => 'leave_approvals', 'leave_year' => 'leave_years', 'leave_policy' => 'leave_policies',
        'leave_quota' => 'leave_quotas', 'leave_quotas' => 'leave_quotas', 'leave_quota_logs' => 'leave_logs',
        'paid_quota' => 'leave_quotas', 'paid_des_quota' => 'leave_quotas', 'wfh_quota' => 'leave_quotas', 'casual_quota' => 'leave_quotas',
        'latest_remark' => 'leave_remarks', 'holiday' => 'holidays', 'holidays' => 'holidays',
        'manager' => 'users', 'assigner' => 'users',
        'unrecovered_assets' => 'assets', 'asset_stock' => 'asset_stocks', 'asset_type' => 'asset_types',
        'on_hold_salaries' => 'salaries', 'last_payout' => 'salaries',
    ];

    public const RAW_PATHS = [
        'user.show' => ['user', 'users'], 'user.update' => ['user', 'users'], 'user.destroy' => ['user', 'users'],
        'user.forceDelete' => ['id', 'users'], 'role.update' => ['id', 'roles'], 'permission.update' => ['id', 'permissions'],
        'leaves.holidays.update' => ['id', 'holidays'],
        'leaves.holidays.destroy' => ['id', 'holidays'],
        'employee.view' => ['id', 'employees'], 'employee.destroy' => ['id', 'employees'],
        'employee.destroyNew' => ['id', 'employees'], 'employee.career.view' => ['id', 'career_histories'],
        'employee.career.edit' => ['id', 'career_histories'],
        'employee.documents.submissions' => ['documentRequest', 'employee_document_requests'],
        'employee.printAppointmentLetter' => ['id', 'employees'], 'employee.printAgreement' => ['id', 'employees'],
        'employee.printAssetPolicy' => ['id', 'employees'], 'employee.relievingLetter' => ['id', 'employees'],
        'employee.printInternCertificate' => ['id', 'employees'], 'employee.printCertificate' => ['id', 'employees'],
        'employee.printConsent' => ['id', 'employees'], 'employee.documentConsent' => ['id', 'employees'],
        'employee.printFnfSettlement' => ['id', 'employees'], 'employee.printAcknowledgementLetter' => ['id', 'employees'],
        'employee.printInternAcknowledgementLetter' => ['id', 'employees'], 'employee.printExitInterview' => ['id', 'employees'],
    ];

    public const BODY_IDS = [
        'user.assignrole' => 'users', 'user.revokerole' => 'users',
        'employee.sendJoiningConfirmationEmail' => 'employees', 'employee.resendExpiredLink' => 'employees',
        'employee.resendForRejectedDocuments' => 'employees', 'employee.hrAdditionalDocumentUpload' => 'employees',
        'employee.viewDocumentRemarks' => 'employee_document_requests', 'employee.hrDocumentUpload' => 'employee_document_requests',
        'employee.toggleDocVerificationStatus' => 'employee_document_requests', 'employee.markDocumentAsReceived' => 'employee_document_requests',
        'employee.removeDocumentRecord' => 'employee_document_requests',
        'employee.convertToEmployee' => 'employees', 'employee.wfhStatusUpdate' => 'users', 'updateProfile' => 'users',
        'employee.career.mail' => 'career_histories', 'employee.career.revoke' => 'career_histories',
        'employee.resignationProcess' => 'employees', 'employee.updateResignationDetails' => 'employees',
        'employee.finishDeboarding' => 'employees', 'employee.generateOfferLetter' => 'employees',
        'employee.printExperienceLetter' => 'employees', 'employee.printRelievingLetter' => 'employees',
        'employee.fetchSubDepartmentAndDesignation' => 'departments', 'department.fetchDesignation' => 'departments',
        'department.toggleStatus' => 'departments', 'subDepartment.toggleStatus' => 'sub_departments',
        'designation.toggleStatus' => 'designations',
    ];

    /** Route-specific mappings for inputs whose names are shared by unrelated modules. */
    public const LEAVE_INPUTS = [
        'leaves.store' => ['type' => 'leave_types', 'employee' => 'employees'],
        'leaves.preview' => ['type' => 'leave_types', 'employee' => 'employees'],
        'leaves.update' => ['type' => 'leave_types'],
        'leaves.application-options' => ['employee' => 'employees'],
        'leaves.filter' => ['employee' => 'users'],
        'leaves.quotas.store' => ['employees' => 'employees', 'types' => 'leave_types'],
        'leaves.quotas.monthly.store' => ['employees' => 'employees'],
        'leaves.quotas.logs.filter' => ['employee' => 'employees', 'leave_type' => 'leave_types'],
    ];

    /**
     * Selects the record type the public identifier middleware uses for top-level response IDs.
     */
    public static function responseType(string $route, string $resource): ?string
    {
        return match ($route) {
            'auth.login', 'auth.me', 'user.index', 'user.store', 'user.show', 'user.update', 'user.assignrole', 'user.revokerole' => 'users',
            'role.index', 'role.store', 'role.update' => 'roles',
            'permission.index', 'permission.store', 'permission.update', 'role.fetchPermission' => 'permissions',
            'employee.index', 'employee.view', 'adminemployee.store', 'headquarters.fetchFilledEmployees' => 'employees',
            'employeeDocumentTypes.index', 'employeeDocumentTypes.store' => 'employee_document_types',
            'employee.documentsIndex' => 'employee_document_requests',
            'employee.documents.submissions' => 'employee_documents',
            'employees.career.index', 'employee.career.view' => 'career_histories',
            'employee.salaries' => 'salaries', 'employee.fetchActiveBifurcation' => 'salary_bifurcations',
            'department.index', 'department.store', 'department.show', 'department.update' => 'departments',
            'subDepartment.index', 'subDepartment.store', 'subDepartment.view', 'subDepartment.update' => 'sub_departments',
            'designation.index', 'designation.store', 'designation.view', 'designation.update' => 'designations',
            'headquarters.index', 'headquarters.store', 'headquarters.view', 'headquarters.update' => 'headquarters',
            'activityLog' => 'activity_logs',
            'leaves.remarks' => 'leave_remarks',
            'leaves.managers.index' => 'users',
            'employee.fetchSubDepartmentAndDesignation', 'department.fetchDesignation' => match ($resource) {
                'designations' => 'designations', 'sub-departments' => 'sub_departments',
                'skills' => 'skills', 'vacancies' => 'job_vacancies',
                default => $route === 'department.fetchDesignation' ? 'designations' : 'sub_departments',
            },
            default => null,
        };
    }
}
