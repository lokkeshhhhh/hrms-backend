<?php

namespace App\Enums;

use App\Enums\Attributes\PermissionDefinition;
use LogicException;
use ReflectionEnumUnitCase;

enum Permission: string
{
    public const DEFAULT_ROLES = [
        'admin',
        'hr',
        'sales',
        'accounts',
        'employee',
        'intern',
        'manager',
        'marketing',
        'contract',
        'developer',
        'founder-assistant',
        'general-manager',
        'senior_manager',
        'sub-manager',
        'ta',
    ];

    #[PermissionDefinition('hr', 'Manage managed storage', 'Configure and migrate private storage.', ['admin'])]
    case StorageManage = 'storage.manage';
    #[PermissionDefinition('hr', 'Clean up retained storage sources', 'Delete verified storage source copies after retention.', ['admin'])]
    case StorageSourceCleanup = 'storage.source.cleanup';

    #[PermissionDefinition('hr', 'Manage employee workflows', 'Configure drafts and view employee workflow executions.', ['admin', 'hr'])]
    case WorkflowManage = 'workflow.manage';
    #[PermissionDefinition('hr', 'Publish employee workflows', 'Publish, activate and manage employee workflow executions.', ['admin', 'hr'])]
    case WorkflowPublish = 'workflow.publish';
    #[PermissionDefinition('hr', 'Resolve employee workflow tasks', 'Resolve employee workflow tasks with the applicable business permission.', ['admin', 'hr', 'manager', 'accounts', 'general-manager'])]
    case WorkflowResolve = 'workflow.resolve';

    // Employee
    #[PermissionDefinition('employee', 'View employee ID cards', 'Preview and download employee ID cards.', ['admin', 'hr'])]
    case EmployeeCardView = 'employee.id_card.view';
    #[PermissionDefinition('employee', 'Record employee settlement payment', 'Record employee settlement payment.', ['admin', 'accounts'])]
    case EmployeeSettlementPayment = 'employee.settlement.payment';
    #[PermissionDefinition('employee', 'Approve employee settlement', 'Approve employee settlement.', ['admin', 'accounts'])]
    case EmployeeSettlementApprove = 'employee.settlement.approve';
    #[PermissionDefinition('employee', 'Calculate employee settlement', 'Calculate employee settlement.', ['admin', 'accounts'])]
    case EmployeeSettlementCalculate = 'employee.settlement.calculate';
    #[PermissionDefinition('employee', 'Record separation and clearance reviews', 'Record separation and clearance reviews.', ['admin', 'hr'])]
    case EmployeeOffboardingReview = 'employee.offboarding.review';
    #[PermissionDefinition('employee', 'Manage employee policies', 'Manage employee policies.', ['admin', 'hr'])]
    case EmployeePolicyManage = 'employee.policy.manage';
    #[PermissionDefinition('employee', 'Assign employee codes', 'Assign employee codes.', ['admin', 'hr'])]
    case EmployeeCodeAssign = 'employee.code.assign';
    #[PermissionDefinition('employee', 'Assign and change manual employee codes', 'Assign and change manual employee codes.', ['admin', 'hr'])]
    case EmployeeCodeOverride = 'employee.code.override';
    #[PermissionDefinition('employee', 'Assign and change work email', 'Assign and change work email.', ['admin', 'hr'])]
    case EmployeeWorkEmailUpdate = 'employee.work_email.update';
    #[PermissionDefinition('employee', 'Review onboarding readiness and complete onboarding', 'Review onboarding readiness and complete onboarding.', ['admin', 'hr'])]
    case EmployeeOnboardingReview = 'employee.onboarding.review';
    #[PermissionDefinition('employee', 'Approve onboarding exceptions', 'Approve onboarding exceptions.', ['admin', 'hr'])]
    case EmployeeOnboardingException = 'employee.onboarding.exception';
    #[PermissionDefinition('employee', 'Review and confirm probation', 'Review and confirm probation.', ['admin', 'hr'])]
    case EmployeeProbationReview = 'employee.probation.review';
    #[PermissionDefinition('employee', 'View, suspend and restore employee mailboxes', 'View, suspend and restore employee mailboxes.', ['admin', 'hr'])]
    case EmployeeMailboxManage = 'employee.mailbox.manage';
    #[PermissionDefinition('employee', 'Create new user for employee', 'Allows authorized users to create new user for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeAccountCreate = 'employee.account.create';
    #[PermissionDefinition('employee', 'Assign employment roles', 'Delegate the employee, intern and contract roles during onboarding.', ['hr', 'ta', 'general-manager'])]
    case EmployeeAssignEmploymentRole = 'employee.account.assign_employment_role';
    #[PermissionDefinition('employee', 'Generate email address for employee', 'Allows authorized users to generate email address for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeAccountEmailSuggest = 'employee.account.email.suggest';
    #[PermissionDefinition('employee', 'Toggle status for employee', 'Allows authorized users to toggle status for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeAccountSuspensionUpdate = 'employee.account.suspension.update';
    #[PermissionDefinition('employee', 'Print acknowledgement letter for employee', 'Allows authorized users to print acknowledgement letter for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeAcknowledgementLetterGenerate = 'employee.letters.acknowledgement.generate';
    #[PermissionDefinition('employee', 'Activate employee for employee', 'Allows authorized users to activate employee for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeActivate = 'employee.onboarding.activate';
    #[PermissionDefinition('employee', 'Address details for employee', 'Allows authorized users to address details for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeAddressUpdate = 'employee.address.update';
    #[PermissionDefinition('employee', 'Print agreement v2 for employee', 'Allows authorized users to print agreement v2 for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeAgreementGenerate = 'employee.letters.agreement.generate';
    #[PermissionDefinition('employee', 'Print appointment letter for employee', 'Allows authorized users to print appointment letter for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeAppointmentLetterGenerate = 'employee.letters.appointment.generate';
    #[PermissionDefinition('employee', 'List employee', 'Allows authorized users to list employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeArchiveView = 'employee.archive.view';
    #[PermissionDefinition('employee', 'Print asset policy for employee', 'Allows authorized users to print asset policy for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeAssetPolicyGenerate = 'employee.letters.asset_policy.generate';
    #[PermissionDefinition('employee', 'Banking details for employee', 'Allows authorized users to banking details for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeBankingUpdate = 'employee.banking.update';
    #[PermissionDefinition('employee', 'View employee banking details', 'Read employee bank account and statutory identifiers.', ['admin', 'hr', 'accounts', 'general-manager', 'ta'])]
    case EmployeeBankingView = 'employee.banking.view';
    #[PermissionDefinition('employee', 'Create employee career history', 'Allows authorized users to create employee career history.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeCareerCreate = 'employee.career.create';
    #[PermissionDefinition('employee', 'Fetch sub department and designation for employee career history', 'Allows authorized users to fetch sub department and designation for employee career history.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeCareerLookupsView = 'employee.career.lookups.view';
    #[PermissionDefinition('employee', 'Mail for employee career history', 'Allows authorized users to mail for employee career history.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeCareerNotify = 'employee.career.notify';
    #[PermissionDefinition('employee', 'View employee career history', 'Allows authorized users to view employee career history.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeCareerRecordView = 'employee.career.record.view';
    #[PermissionDefinition('employee', 'Revoke career for employee career history', 'Allows authorized users to revoke career for employee career history.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeCareerRevoke = 'employee.career.revoke';
    #[PermissionDefinition('employee', 'Career invalidate', 'Allows the career invalidate operation within employees.', ['admin'])]
    case EmployeeCareerRevokeAccess = 'employee.career.revoke_access';
    #[PermissionDefinition('employee', 'Read edit details for employee career history', 'Allows authorized users to read edit details for employee career history.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeCareerUpdate = 'employee.career.update';
    #[PermissionDefinition('employee', 'List employee career history', 'Allows authorized users to list employee career history.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeCareerView = 'employee.career.view';
    #[PermissionDefinition('employee', 'View all employee career history', 'Read career records for other employees.', ['admin', 'hr'])]
    case EmployeeCareerViewAll = 'employee.career.view_all';
    #[PermissionDefinition('employee', 'Print certificate for employee', 'Allows authorized users to print certificate for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeCertificateGenerate = 'employee.letters.certificate.generate';
    #[PermissionDefinition('employee', 'Print consent for employee', 'Allows authorized users to print consent for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeConsentLetterGenerate = 'employee.letters.consent.generate';
    #[PermissionDefinition('employee', 'Employee create', 'Allows the employee create operation within employees.', ['admin', 'hr'])]
    case EmployeeCreate = 'employee.create';
    #[PermissionDefinition('employee', 'Employee delete', 'Allows the employee delete operation within employees.', ['admin'])]
    case EmployeeDelete = 'employee.delete';
    #[PermissionDefinition('employee', 'Access employee directory', 'Access employee directory screens and records.', ['admin', 'hr'])]
    case EmployeeDirectoryAccess = 'employee.directory.access';
    #[PermissionDefinition('employee', 'Manage direct reports', 'Appear as an eligible reporting or people manager.', ['manager'])]
    case EmployeeManageReports = 'employee.reports.manage';
    #[PermissionDefinition('employee', 'Print document consent for employee', 'Allows authorized users to print document consent for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeDocumentConsent = 'employee.letters.document_consent.generate';
    #[PermissionDefinition('employee', 'Fetch employee document remarks for employee', 'Allows authorized users to fetch employee document remarks for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeDocumentRemarksView = 'employee.documents.remarks.view';
    #[PermissionDefinition('employee', 'Create employee document type', 'Allows authorized users to create employee document type.', ['admin', 'general-manager', 'hr'])]
    case EmployeeDocumentTypesCreate = 'employee.document_types.create';
    #[PermissionDefinition('employee', 'Toggle status for employee document type', 'Allows authorized users to toggle status for employee document type.', ['admin', 'general-manager', 'hr'])]
    case EmployeeDocumentTypesStatusUpdate = 'employee.document_types.status.update';
    #[PermissionDefinition('employee', 'Update employee document type', 'Allows authorized users to update employee document type.', ['admin', 'general-manager', 'hr'])]
    case EmployeeDocumentTypesUpdate = 'employee.document_types.update';
    #[PermissionDefinition('employee', 'List employee document type', 'Allows authorized users to list employee document type.', ['admin', 'general-manager', 'hr'])]
    case EmployeeDocumentTypesView = 'employee.document_types.view';
    #[PermissionDefinition('employee', 'Hr additional document upload for employee', 'Allows authorized users to hr additional document upload for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeDocumentsAdd = 'employee.documents.add';
    #[PermissionDefinition('employee', 'Remove document record for employee', 'Allows authorized users to remove document record for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeDocumentsDelete = 'employee.documents.delete';
    #[PermissionDefinition('employee', 'Employee remove document', 'Allows the employee remove document operation within employees.', ['admin'])]
    case EmployeeDocumentsDeleteAccess = 'employee.documents.delete_access';
    #[PermissionDefinition('employee', 'Download employee document', 'Download an uploaded onboarding or employment document.', ['admin', 'hr', 'general-manager'])]
    case EmployeeDocumentsDownload = 'employee.documents.download';
    #[PermissionDefinition('employee', 'Mark document as received for employee', 'Allows authorized users to mark document as received for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeDocumentsReceive = 'employee.documents.receive';
    #[PermissionDefinition('employee', 'Resend for rejected documents for employee', 'Allows authorized users to resend for rejected documents for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeDocumentsRequestReplacement = 'employee.documents.request_replacement';
    #[PermissionDefinition('employee', 'Hr document upload for employee', 'Allows authorized users to hr document upload for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeDocumentsUpload = 'employee.documents.upload';
    #[PermissionDefinition('employee', 'Toggle doc verification status for employee', 'Allows authorized users to toggle doc verification status for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeDocumentsVerify = 'employee.documents.verify';
    #[PermissionDefinition('employee', 'Uploaded documents for employee', 'Allows authorized users to uploaded documents for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeDocumentsView = 'employee.documents.view';
    #[PermissionDefinition('employee', 'Dues data for employee', 'Allows authorized users to dues data for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeDuesView = 'employee.offboarding.dues.view';
    #[PermissionDefinition('employee', 'Emergency details for employee', 'Allows authorized users to emergency details for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeEmergencyContactsUpdate = 'employee.emergency_contacts.update';
    #[PermissionDefinition('employee', 'Convert to employee for employee', 'Allows authorized users to convert to employee for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeEmploymentConvert = 'employee.employment.convert';
    #[PermissionDefinition('employee', 'Print exit interview for employee', 'Allows authorized users to print exit interview for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeExitInterviewGenerate = 'employee.letters.exit_interview.generate';
    #[PermissionDefinition('employee', 'Print experience letter for employee', 'Allows authorized users to print experience letter for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeExperienceLetterGenerate = 'employee.letters.experience.generate';
    #[PermissionDefinition('employee', 'Print intern acknowledgement letter for employee', 'Allows authorized users to print intern acknowledgement letter for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeInternAcknowledgementGenerate = 'employee.letters.intern_acknowledgement.generate';
    #[PermissionDefinition('employee', 'Print intern certificate for employee', 'Allows authorized users to print intern certificate for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeInternCertificateGenerate = 'employee.letters.intern_certificate.generate';
    #[PermissionDefinition('employee', 'Create mail account for employee', 'Allows authorized users to create mail account for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeMailboxCreate = 'employee.mailbox.create';
    #[PermissionDefinition('employee', 'Extend notice period for employee', 'Allows authorized users to extend notice period for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeNoticePeriodExtend = 'employee.offboarding.notice_period.extend';
    #[PermissionDefinition('employee', 'Finish deboard for employee', 'Allows authorized users to finish deboard for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeOffboardingComplete = 'employee.offboarding.complete';
    #[PermissionDefinition('employee', 'Generate offer letter for employee', 'Allows authorized users to generate offer letter for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeOfferLetterGenerate = 'employee.letters.offer.generate';
    #[PermissionDefinition('employee', 'Store initial data for employee', 'Allows authorized users to store initial data for employee.', ['admin', 'hr'])]
    case EmployeeOnboardingCreate = 'employee.onboarding.create';
    #[PermissionDefinition('employee', 'Create employee', 'Allows authorized users to create employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeOnboardingCreateWithAccount = 'employee.onboarding.create_with_account';
    #[PermissionDefinition('employee', 'Destroy new for employee', 'Allows authorized users to destroy new for employee.', ['admin'])]
    case EmployeeOnboardingDelete = 'employee.onboarding.delete';
    #[PermissionDefinition('employee', 'Resend expired link for employee', 'Allows authorized users to resend expired link for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeOnboardingInvitationResend = 'employee.onboarding.invitation.resend';
    #[PermissionDefinition('employee', 'Send joining confirmation email for employee', 'Allows authorized users to send joining confirmation email for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeOnboardingInvitationSend = 'employee.onboarding.invitation.send';
    #[PermissionDefinition('employee', 'Read creation options for employee', 'Allows authorized users to read creation options for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeOnboardingOptionsView = 'employee.onboarding.options.view';
    #[PermissionDefinition('employee', 'Fetch sub department and designation for employee', 'Allows authorized users to fetch sub department and designation for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeOrganizationView = 'employee.organization.view';
    #[PermissionDefinition('employee', 'Activity log for dashboard', 'Allows authorized users to activity log for dashboard.', ['accounts', 'admin', 'employee', 'general-manager', 'hr', 'intern', 'manager', 'sales'])]
    case EmployeeOwnActivityView = 'employee.self.activity.view';
    #[PermissionDefinition('employee', 'List employee career history', 'Allows authorized users to list employee career history.', ['admin', 'employee', 'intern'])]
    case EmployeeOwnCareerView = 'employee.self.career.view';
    #[PermissionDefinition('employee', 'Change mail password for dashboard', 'Allows authorized users to change mail password for dashboard.', ['accounts', 'admin', 'employee', 'general-manager', 'hr', 'intern', 'manager', 'sales'])]
    case EmployeeOwnMailboxPasswordUpdate = 'employee.self.mailbox.password.update';
    #[PermissionDefinition('employee', 'Change password for dashboard', 'Allows authorized users to change password for dashboard.', ['accounts', 'admin', 'employee', 'general-manager', 'hr', 'intern', 'manager', 'sales'])]
    case EmployeeOwnPasswordUpdate = 'employee.self.password.update';
    #[PermissionDefinition('employee', 'Config update for dashboard', 'Allows authorized users to config update for dashboard.', ['accounts', 'admin', 'employee', 'general-manager', 'hr', 'intern', 'manager', 'sales'])]
    case EmployeeOwnPreferencesUpdate = 'employee.self.preferences.update';
    #[PermissionDefinition('employee', 'Update profile for employee', 'Allows authorized users to update profile for employee.', ['accounts', 'admin', 'employee', 'general-manager', 'hr', 'intern', 'manager', 'sales'])]
    case EmployeeOwnProfileUpdate = 'employee.self.profile.update';
    #[PermissionDefinition('employee', 'Profile for dashboard', 'Allows authorized users to profile for dashboard.', ['accounts', 'admin', 'employee', 'general-manager', 'hr', 'intern', 'manager', 'sales'])]
    case EmployeeOwnProfileView = 'employee.self.profile.view';
    #[PermissionDefinition('employee', 'Personal details for employee', 'Allows authorized users to personal details for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeePersonalDetailsUpdate = 'employee.personal_details.update';
    #[PermissionDefinition('employee', 'Pincode for employee', 'Allows authorized users to pincode for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeePincodeLookup = 'employee.pincode.lookup';
    #[PermissionDefinition('employee', 'Read edit details for employee', 'Allows authorized users to read edit details for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeProfileEditView = 'employee.profile.edit.view';
    #[PermissionDefinition('employee', 'View employee', 'Allows authorized users to view employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeProfileView = 'employee.profile.view';
    #[PermissionDefinition('employee', 'Delete employee', 'Allows authorized users to delete employee.', ['admin'])]
    case EmployeeRecordDelete = 'employee.record.delete';
    #[PermissionDefinition('employee', 'Hr reference add for employee', 'Allows authorized users to hr reference add for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeReferencesCreate = 'employee.references.create';
    #[PermissionDefinition('employee', 'Update reference verification for employee', 'Allows authorized users to update reference verification for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeReferencesVerify = 'employee.references.verify';
    #[PermissionDefinition('employee', 'References for employee', 'Allows authorized users to references for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeReferencesView = 'employee.references.view';
    #[PermissionDefinition('employee', 'Print relieving letter for employee', 'Allows authorized users to print relieving letter for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeRelievingLetterGenerate = 'employee.letters.relieving.generate';
    #[PermissionDefinition('employee', 'Relieving letter for employee', 'Allows authorized users to relieving letter for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeRelievingLetterView = 'employee.letters.relieving.view';
    #[PermissionDefinition('employee', 'Resignation process for employee', 'Allows authorized users to resignation process for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeResignationCreate = 'employee.offboarding.resignation.create';
    #[PermissionDefinition('employee', 'Revoke resignation for employee', 'Allows authorized users to revoke resignation for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeResignationRevoke = 'employee.offboarding.resignation.revoke';
    #[PermissionDefinition('employee', 'Update resignation details for employee', 'Allows authorized users to update resignation details for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeResignationUpdate = 'employee.offboarding.resignation.update';
    #[PermissionDefinition('employee', 'Salaries for employee', 'Allows authorized users to salaries for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeSalariesView = 'employee.salaries.view';
    #[PermissionDefinition('employee', 'Fetch active bifurcation for employee', 'Allows authorized users to fetch active bifurcation for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeSalaryBifurcationView = 'employee.salary_bifurcation.view';
    #[PermissionDefinition('employee', 'Salary details for employee', 'Allows authorized users to salary details for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeSalaryDetailsUpdate = 'employee.salary_details.update';
    #[PermissionDefinition('employee', 'Complete fnf for employee', 'Allows authorized users to complete fnf for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeSettlementComplete = 'employee.offboarding.settlement.complete';
    #[PermissionDefinition('employee', 'Print fnf settlement for employee', 'Allows authorized users to print fnf settlement for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeSettlementLetterGenerate = 'employee.letters.settlement.generate';
    #[PermissionDefinition('employee', 'Employee update', 'Allows the employee update operation within employees.', ['admin', 'hr'])]
    case EmployeeUpdate = 'employee.update';
    #[PermissionDefinition('employee', 'View employee directory', 'List employees in the directory.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeView = 'employee.view';
    #[PermissionDefinition('employee', 'Work details for employee', 'Allows authorized users to work details for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeWorkDetailsUpdate = 'employee.work_details.update';
    #[PermissionDefinition('employee', 'Wfh status update for employee', 'Allows authorized users to wfh status update for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeWorkLocationUpdate = 'employee.work_location.update';
    #[PermissionDefinition('employee', 'Additional work details for employee', 'Allows authorized users to additional work details for employee.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case EmployeeWorkSettingsUpdate = 'employee.work_settings.update';

    // Attendance
    #[PermissionDefinition('attendance', 'List attendance', 'Allows authorized users to list attendance.', ['admin', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case AttendanceArchivedEmployees = 'attendance.attendance.archived_employees';
    #[PermissionDefinition('attendance', 'Attendance details for attendance', 'Allows authorized users to attendance details for attendance.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case AttendanceAttendanceDetails = 'attendance.attendance.attendance_details';
    #[PermissionDefinition('attendance', 'Attendance log remarks history for attendance', 'Allows authorized users to attendance log remarks history for attendance.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case AttendanceAttendanceLogRemarksHistory = 'attendance.attendance.attendance_log_remarks_history';
    #[PermissionDefinition('attendance', 'Change status for attendance', 'Allows authorized users to change status for attendance.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case AttendanceChangeStatus = 'attendance.attendance.change_status';
    #[PermissionDefinition('attendance', 'Attendance discrepancy for attendance', 'Allows authorized users to attendance discrepancy for attendance.', ['admin', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case AttendanceDiscrepancy = 'attendance.attendance.discrepancy';
    #[PermissionDefinition('attendance', 'Filter attendance for attendance', 'Allows authorized users to filter attendance for attendance.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case AttendanceFilterAttendance = 'attendance.attendance.filter_attendance';
    #[PermissionDefinition('attendance', 'List attendance', 'Allows authorized users to list attendance.', ['admin', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case AttendanceIndex = 'attendance.attendance.index';
    #[PermissionDefinition('attendance', 'View attendance log for attendance', 'Allows authorized users to view attendance log for attendance.', ['admin', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case AttendanceLogsArchivedEmployees = 'attendance.attendance.logs_archived_employees';
    #[PermissionDefinition('attendance', 'Reconcile absent attendance log for attendance', 'Allows authorized users to reconcile absent attendance log for attendance.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case AttendanceReconcileAbsentAttendanceLog = 'attendance.attendance.reconcile_absent_attendance_log';
    #[PermissionDefinition('attendance', 'Reconcile attendance log for attendance', 'Allows authorized users to reconcile attendance log for attendance.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case AttendanceReconcileAttendanceLog = 'attendance.attendance.reconcile_attendance_log';
    #[PermissionDefinition('attendance', 'Report for attendance', 'Allows authorized users to report for attendance.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case AttendanceAttendanceReport = 'attendance.attendance.report';
    #[PermissionDefinition('attendance', 'Create attendance', 'Allows authorized users to create attendance.', ['admin', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case AttendanceStore = 'attendance.attendance.store';
    #[PermissionDefinition('attendance', 'Update attendance', 'Allows authorized users to update attendance.', ['admin', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case AttendanceAttendanceUpdate = 'attendance.attendance.update';
    #[PermissionDefinition('attendance', 'View attendance log for attendance', 'Allows authorized users to view attendance log for attendance.', ['admin', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case AttendanceViewLog = 'attendance.attendance.view_log';
    #[PermissionDefinition('attendance', 'Filter for attendance', 'Allows authorized users to filter for attendance.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case AttendanceAttendanceReportFilter = 'attendance.attendance_report.filter';
    #[PermissionDefinition('attendance', 'Filter attendance details for attendance', 'Allows authorized users to filter attendance details for attendance.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case AttendanceFilterAttendanceDetails = 'attendance.filter_attendance_details';
    #[PermissionDefinition('attendance', 'Attendance create', 'Allows the attendance create operation within attendance.', ['admin', 'employee', 'intern'])]
    case AttendanceCreate = 'attendance_create';
    #[PermissionDefinition('attendance', 'Attendance log read', 'Allows the attendance log read operation within attendance.', ['admin', 'employee', 'hr', 'intern'])]
    case AttendanceLogRead = 'attendance_log_read';
    #[PermissionDefinition('attendance', 'Attendance log update', 'Allows the attendance log update operation within attendance.', ['admin', 'hr'])]
    case AttendanceLogUpdate = 'attendance_log_update';
    #[PermissionDefinition('attendance', 'Attendance report', 'Allows the attendance report operation within attendance.', ['admin', 'hr'])]
    case AttendanceReport = 'attendance_report';
    #[PermissionDefinition('attendance', 'Attendance update', 'Allows the attendance update operation within attendance.', ['admin', 'employee', 'hr', 'intern', 'manager'])]
    case AttendanceUpdate = 'attendance_update';

    // Timelogs
    #[PermissionDefinition('timelogs', 'Timelog create', 'Allows the timelog create operation within timelogs.', ['admin', 'employee', 'intern', 'manager'])]
    case TimelogCreate = 'timelog_create';
    #[PermissionDefinition('timelogs', 'Timelog create all', 'Allows the timelog create all operation within timelogs.', ['admin', 'hr'])]
    case TimelogCreateAll = 'timelog_create_all';
    #[PermissionDefinition('timelogs', 'Timelog delete', 'Allows the timelog delete operation within timelogs.', ['admin', 'employee', 'hr', 'intern', 'manager'])]
    case TimelogDelete = 'timelog_delete';
    #[PermissionDefinition('timelogs', 'Timelog export', 'Allows the timelog export operation within timelogs.', ['admin'])]
    case TimelogExport = 'timelog_export';
    #[PermissionDefinition('timelogs', 'Timelog read', 'Allows the timelog read operation within timelogs.', ['admin', 'employee', 'intern', 'manager'])]
    case TimelogRead = 'timelog_read';
    #[PermissionDefinition('timelogs', 'Timelog read all', 'Allows the timelog read all operation within timelogs.', ['admin', 'hr'])]
    case TimelogReadAll = 'timelog_read_all';
    #[PermissionDefinition('timelogs', 'Timelog request read all', 'Allows the timelog request read all operation within timelogs.', ['admin', 'hr'])]
    case TimelogRequestReadAll = 'timelog_request_read_all';
    #[PermissionDefinition('timelogs', 'Timelog request update all', 'Allows the timelog request update all operation within timelogs.', ['admin', 'hr'])]
    case TimelogRequestUpdateAll = 'timelog_request_update_all';
    #[PermissionDefinition('timelogs', 'Timelog resubmit', 'Allows the timelog resubmit operation within timelogs.', ['admin', 'employee', 'hr', 'intern', 'manager'])]
    case TimelogResubmit = 'timelog_resubmit';
    #[PermissionDefinition('timelogs', 'Timelog update', 'Allows the timelog update operation within timelogs.', ['admin', 'employee', 'hr', 'intern', 'manager'])]
    case TimelogUpdate = 'timelog_update';
    #[PermissionDefinition('timelogs', 'Timelog update all', 'Allows the timelog update all operation within timelogs.', ['admin'])]
    case TimelogUpdateAll = 'timelog_update_all';
    #[PermissionDefinition('timelogs', 'Timelog update status', 'Allows the timelog update status operation within timelogs.', ['admin', 'manager'])]
    case TimelogUpdateStatus = 'timelog_update_status';
    #[PermissionDefinition('timelogs', 'Read creation options for timelog', 'Allows authorized users to read creation options for timelog.', ['admin'])]
    case TimelogsAdminTimelogCreate = 'timelogs.admin.timelog.create';
    #[PermissionDefinition('timelogs', 'Destroy admin', 'Allows DELETE /api/v1/admin/timelog/{id}.', ['admin'])]
    case TimelogsAdminTimelogDestroy = 'timelogs.admin.timelog.destroy';
    #[PermissionDefinition('timelogs', 'Read edit details for timelog', 'Allows authorized users to read edit details for timelog.', ['admin'])]
    case TimelogsAdminTimelogEdit = 'timelogs.admin.timelog.edit';
    #[PermissionDefinition('timelogs', 'Edit request for timelog', 'Allows authorized users to edit request for timelog.', ['admin'])]
    case TimelogsAdminTimelogEditRequest = 'timelogs.admin.timelog.edit_request';
    #[PermissionDefinition('timelogs', 'Export timelog for timelog', 'Allows authorized users to export timelog for timelog.', ['admin'])]
    case TimelogsAdminTimelogExport = 'timelogs.admin.timelog.export';
    #[PermissionDefinition('timelogs', 'Fetch project employees for timelog', 'Allows authorized users to fetch project employees for timelog.', ['admin'])]
    case TimelogsAdminTimelogFetchProjectEmployees = 'timelogs.admin.timelog.fetch_project_employees';
    #[PermissionDefinition('timelogs', 'Fetch tasks for timelog', 'Allows authorized users to fetch tasks for timelog.', ['admin'])]
    case TimelogsAdminTimelogFetchTasks = 'timelogs.admin.timelog.fetch_tasks';
    #[PermissionDefinition('timelogs', 'Filter daily logs for timelog', 'Allows authorized users to filter daily logs for timelog.', ['admin'])]
    case TimelogsAdminTimelogFilterDailyLogs = 'timelogs.admin.timelog.filter_daily_logs';
    #[PermissionDefinition('timelogs', 'Filter logs for timelog', 'Allows authorized users to filter logs for timelog.', ['admin'])]
    case TimelogsAdminTimelogFilterLogs = 'timelogs.admin.timelog.filter_logs';
    #[PermissionDefinition('timelogs', 'List timelog', 'Allows authorized users to list timelog.', ['accounts', 'admin'])]
    case TimelogsAdminTimelogIndex = 'timelogs.admin.timelog.index';
    #[PermissionDefinition('timelogs', 'Create timelog', 'Allows authorized users to create timelog.', ['admin'])]
    case TimelogsAdminTimelogStore = 'timelogs.admin.timelog.store';
    #[PermissionDefinition('timelogs', 'Update timelog', 'Allows authorized users to update timelog.', ['admin'])]
    case TimelogsAdminTimelogUpdate = 'timelogs.admin.timelog.update';
    #[PermissionDefinition('timelogs', 'Update request for timelog', 'Allows authorized users to update request for timelog.', ['admin'])]
    case TimelogsAdminTimelogUpdateRequest = 'timelogs.admin.timelog.update_request';
    #[PermissionDefinition('timelogs', 'View time log for timelog', 'Allows authorized users to view time log for timelog.', ['accounts', 'admin'])]
    case TimelogsAdminTimelogViewLog = 'timelogs.admin.timelog.view_log';
    #[PermissionDefinition('timelogs', 'Request logs for timelog', 'Allows authorized users to request logs for timelog.', ['accounts', 'admin'])]
    case TimelogsAdminTimelogViewRequestLogs = 'timelogs.admin.timelog.view_request_logs';
    #[PermissionDefinition('timelogs', 'Change request status for timelog', 'Allows authorized users to change request status for timelog.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case TimelogsTimelogChangeRequestStatus = 'timelogs.timelog.change_request_status';
    #[PermissionDefinition('timelogs', 'Change status for timelog', 'Allows authorized users to change status for timelog.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case TimelogsTimelogChangeStatus = 'timelogs.timelog.change_status';
    #[PermissionDefinition('timelogs', 'Read creation options for timelog', 'Allows authorized users to read creation options for timelog.', ['admin', 'employee', 'intern', 'manager'])]
    case TimelogsTimelogCreate = 'timelogs.timelog.create';
    #[PermissionDefinition('timelogs', 'Create working leave for timelog', 'Allows authorized users to create working leave for timelog.', ['admin', 'employee', 'intern', 'manager'])]
    case TimelogsTimelogCreateWorkingLeave = 'timelogs.timelog.create_working_leave';
    #[PermissionDefinition('timelogs', 'Delete timelog', 'Allows authorized users to delete timelog.', ['admin', 'employee', 'intern', 'manager'])]
    case TimelogsTimelogDestroy = 'timelogs.timelog.destroy';
    #[PermissionDefinition('timelogs', 'Read edit details for timelog', 'Allows authorized users to read edit details for timelog.', ['admin', 'employee', 'intern', 'manager'])]
    case TimelogsTimelogEdit = 'timelogs.timelog.edit';
    #[PermissionDefinition('timelogs', 'Fetch requested by for timelog', 'Allows authorized users to fetch requested by for timelog.', ['admin', 'employee', 'intern', 'manager'])]
    case TimelogsTimelogFetchRequestedBy = 'timelogs.timelog.fetch_requested_by';
    #[PermissionDefinition('timelogs', 'Fetch tasks for timelog', 'Allows authorized users to fetch tasks for timelog.', ['admin', 'employee', 'intern', 'manager'])]
    case TimelogsTimelogFetchTasks = 'timelogs.timelog.fetch_tasks';
    #[PermissionDefinition('timelogs', 'Fetch timelog records for timelog', 'Allows authorized users to fetch timelog records for timelog.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case TimelogsTimelogFetchTimelogRecords = 'timelogs.timelog.fetch_timelog_records';
    #[PermissionDefinition('timelogs', 'List timelog', 'Allows authorized users to list timelog.', ['admin', 'employee', 'intern', 'manager'])]
    case TimelogsTimelogIndex = 'timelogs.timelog.index';
    #[PermissionDefinition('timelogs', 'Resubmit edit for timelog', 'Allows authorized users to resubmit edit for timelog.', ['admin', 'employee', 'intern', 'manager'])]
    case TimelogsTimelogResubmitEdit = 'timelogs.timelog.resubmit_edit';
    #[PermissionDefinition('timelogs', 'Resubmit update for timelog', 'Allows authorized users to resubmit update for timelog.', ['admin', 'employee', 'intern', 'manager'])]
    case TimelogsTimelogResubmitUpdate = 'timelogs.timelog.resubmit_update';
    #[PermissionDefinition('timelogs', 'Create timelog', 'Allows authorized users to create timelog.', ['admin', 'employee', 'intern', 'manager'])]
    case TimelogsTimelogStore = 'timelogs.timelog.store';
    #[PermissionDefinition('timelogs', 'Store working leave for timelog', 'Allows authorized users to store working leave for timelog.', ['admin', 'employee', 'intern', 'manager'])]
    case TimelogsTimelogStoreWorkingLeave = 'timelogs.timelog.store_working_leave';
    #[PermissionDefinition('timelogs', 'Update timelog', 'Allows authorized users to update timelog.', ['admin', 'employee', 'intern', 'manager'])]
    case TimelogsTimelogUpdate = 'timelogs.timelog.update';

    // Leaves
    #[PermissionDefinition('leaves', 'Assign leave approvers', 'Assign leave approvers.', ['admin', 'hr'])]
    case LeaveAssign = 'leave.assign';
    #[PermissionDefinition('leaves', 'Override leave policy with an audit reason', 'Override leave policy with an audit reason.', ['admin', 'hr'])]
    case LeaveOverride = 'leave.override';
    #[PermissionDefinition('leaves', 'Deactivate leave types', 'Deactivate leave types.', ['admin', 'hr'])]
    case LeaveTypeDelete = 'leave_type.delete';
    #[PermissionDefinition('leaves', 'View leave policies', 'View leave policies.', ['admin', 'hr'])]
    case LeavePolicyRead = 'leave_policy.read';
    #[PermissionDefinition('leaves', 'Create leave policies', 'Create leave policies.', ['admin', 'hr'])]
    case LeavePolicyCreate = 'leave_policy.create';
    #[PermissionDefinition('leaves', 'Change and publish leave policies', 'Change and publish leave policies.', ['admin', 'hr'])]
    case LeavePolicyUpdate = 'leave_policy.update';
    #[PermissionDefinition('leaves', 'Delete draft leave policies', 'Delete draft leave policies.', ['admin', 'hr'])]
    case LeavePolicyDelete = 'leave_policy.delete';
    #[PermissionDefinition('leaves', 'Assign employee leave policies', 'Assign employee leave policies.', ['admin', 'hr'])]
    case LeavePolicyAssign = 'leave_policy.assign';
    #[PermissionDefinition('leaves', 'Adjust and reconcile leave balances', 'Adjust and reconcile leave balances.', ['admin', 'hr', 'accounts'])]
    case LeaveQuotaUpdate = 'leave_quota.update';
    #[PermissionDefinition('leaves', 'View leave years', 'View leave years.', ['admin', 'hr'])]
    case LeaveYearRead = 'leave_year.read';
    #[PermissionDefinition('leaves', 'Create leave years', 'Create leave years.', ['admin', 'hr'])]
    case LeaveYearCreate = 'leave_year.create';
    #[PermissionDefinition('leaves', 'Update unused leave years', 'Update unused leave years.', ['admin', 'hr'])]
    case LeaveYearUpdate = 'leave_year.update';
    #[PermissionDefinition('leaves', 'Remove unused leave years', 'Remove unused leave years.', ['admin', 'hr'])]
    case LeaveYearDelete = 'leave_year.delete';
    #[PermissionDefinition('leaves', 'Close and settle leave years', 'Close and settle leave years.', ['admin', 'hr'])]
    case LeaveYearClose = 'leave_year.close';
    #[PermissionDefinition('leaves', 'View leave reports', 'View leave reports.', ['admin', 'hr', 'accounts'])]
    case LeaveReportRead = 'leave_report.read';
    #[PermissionDefinition('leaves', 'Holiday create', 'Allows the holiday create operation within leaves.', ['admin', 'hr'])]
    case HolidayCreate = 'holiday_create';
    #[PermissionDefinition('leaves', 'Holiday delete', 'Allows the holiday delete operation within leaves.', ['admin', 'hr'])]
    case HolidayDelete = 'holiday_delete';
    #[PermissionDefinition('leaves', 'Holiday read', 'Allows the holiday read operation within leaves.', ['admin', 'employee', 'hr', 'intern', 'manager'])]
    case HolidayRead = 'holiday_read';
    #[PermissionDefinition('leaves', 'Holiday update', 'Allows the holiday update operation within leaves.', ['admin', 'hr'])]
    case HolidayUpdate = 'holiday_update';
    #[PermissionDefinition('leaves', 'Leave cancel', 'Allows the leave cancel operation within leaves.', ['admin', 'employee', 'hr', 'intern', 'manager'])]
    case LeaveCancel = 'leave.cancel';
    #[PermissionDefinition('leaves', 'Leave create', 'Allows the leave create operation within leaves.', ['accounts', 'admin', 'employee', 'hr', 'intern', 'manager'])]
    case LeaveCreate = 'leave.create';
    #[PermissionDefinition('leaves', 'Select custom discretionary dates', 'Apply for discretionary leave on a date outside the employee holiday calendar and birthday.', ['admin', 'hr'])]
    case LeaveCustomDiscretionary = 'leave.custom_discretionary';
    #[PermissionDefinition('leaves', 'Leave delete', 'Allows the leave delete operation within leaves.', ['accounts', 'admin', 'employee', 'hr', 'intern', 'manager'])]
    case LeaveDelete = 'leave.delete';
    #[PermissionDefinition('leaves', 'Leave manager approve', 'Allows the leave manager approve operation within leaves.', ['admin', 'general-manager', 'hr', 'manager', 'sub-manager'])]
    case LeaveManagerApprove = 'leave.manager_approve';
    #[PermissionDefinition('leaves', 'Leave read', 'Allows the leave read operation within leaves.', ['admin', 'employee', 'intern', 'manager'])]
    case LeaveRead = 'leave.read';
    #[PermissionDefinition('leaves', 'Leave read all', 'Allows the leave read all operation within leaves.', ['accounts', 'admin', 'hr'])]
    case LeaveReadAll = 'leave.read_all';
    #[PermissionDefinition('leaves', 'Leave update', 'Allows the leave update operation within leaves.', ['accounts', 'admin', 'employee', 'hr', 'intern', 'manager'])]
    case LeaveUpdate = 'leave.update';
    #[PermissionDefinition('leaves', 'Leave update status', 'Allows the leave update status operation within leaves.', ['accounts', 'admin', 'hr'])]
    case LeaveUpdateStatus = 'leave.update_status';
    #[PermissionDefinition('leaves', 'Leave quota create', 'Allows the leave quota create operation within leaves.', ['accounts', 'admin'])]
    case LeaveQuotaCreate = 'leave_quota.create';
    #[PermissionDefinition('leaves', 'Leave quota log', 'Allows the leave quota log operation within leaves.', ['accounts', 'admin', 'hr'])]
    case LeaveQuotaLog = 'leave_quota.log';
    #[PermissionDefinition('leaves', 'Leave quota read', 'Allows the leave quota read operation within leaves.', ['accounts', 'admin', 'hr'])]
    case LeaveQuotaRead = 'leave_quota.read';
    #[PermissionDefinition('leaves', 'Leave quota reset', 'Allows the leave quota reset operation within leaves.', ['admin'])]
    case LeaveQuotaReset = 'leave_quota.reset';
    #[PermissionDefinition('leaves', 'Leave type admin only', 'Allows the leave type admin only operation within leaves.', ['admin'])]
    case LeaveTypeAdminOnly = 'leave_type.admin_only';
    #[PermissionDefinition('leaves', 'Leave type create', 'Allows the leave type create operation within leaves.', ['admin'])]
    case LeaveTypeCreate = 'leave_type.create';
    #[PermissionDefinition('leaves', 'Leave type read', 'Allows the leave type read operation within leaves.', ['admin', 'hr'])]
    case LeaveTypeRead = 'leave_type.read';
    #[PermissionDefinition('leaves', 'Leave type update', 'Allows the leave type update operation within leaves.', ['admin'])]
    case LeaveTypeUpdate = 'leave_type.update';
    #[PermissionDefinition('leaves', 'Delete holiday', 'Allows authorized users to delete holiday.', ['admin', 'hr'])]
    case LeavesHolidayDestroy = 'leaves.holiday.destroy';
    #[PermissionDefinition('leaves', 'List holiday', 'Allows authorized users to list holiday.', ['admin', 'employee', 'hr', 'intern', 'manager'])]
    case LeavesHolidayIndex = 'leaves.holiday.index';
    #[PermissionDefinition('leaves', 'Create holiday', 'Allows authorized users to create holiday.', ['admin', 'hr'])]
    case LeavesHolidayStore = 'leaves.holiday.store';
    #[PermissionDefinition('leaves', 'Update holiday', 'Allows authorized users to update holiday.', ['admin', 'hr'])]
    case LeavesHolidayUpdate = 'leaves.holiday.update';
    #[PermissionDefinition('leaves', 'Assign manager for leave', 'Allows authorized users to assign manager for leave.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case LeavesLeaveAssignManager = 'leaves.leave.assign_manager';
    #[PermissionDefinition('leaves', 'Cancel for leave', 'Allows authorized users to cancel for leave.', ['admin', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case LeavesLeaveCancel = 'leaves.leave.cancel';
    #[PermissionDefinition('leaves', 'Download leave attachment', 'Download an attachment for a visible leave application.', ['accounts', 'admin', 'hr', 'employee', 'intern', 'contract', 'manager', 'sub-manager', 'general-manager'])]
    case LeavesLeaveDownloadAttachment = 'leaves.leave.download_attachment';
    #[PermissionDefinition('leaves', 'Fetch employee leave types for leave', 'Allows authorized users to fetch employee leave types for leave.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case LeavesLeaveFetchEmployeeLeaveTypes = 'leaves.leave.fetch_employee_leave_types';
    #[PermissionDefinition('leaves', 'Filter for leave', 'Allows authorized users to filter for leave.', ['accounts', 'admin', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case LeavesLeaveFilter = 'leaves.leave.filter';
    #[PermissionDefinition('leaves', 'Get current quota for leave', 'Allows authorized users to get current quota for leave.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case LeavesLeaveGetCurrentQuota = 'leaves.leave.get_current_quota';
    #[PermissionDefinition('leaves', 'Get managers for leave', 'Allows authorized users to get managers for leave.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case LeavesLeaveGetManagers = 'leaves.leave.get_managers';
    #[PermissionDefinition('leaves', 'Mark unsanctioned for leave', 'Allows authorized users to mark unsanctioned for leave.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case LeavesLeaveMarkUnsanctioned = 'leaves.leave.mark_unsanctioned';
    #[PermissionDefinition('leaves', 'Notify managers for leave', 'Allows authorized users to notify managers for leave.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case LeavesLeaveNotifyManagers = 'leaves.leave.notify_managers';
    #[PermissionDefinition('leaves', 'Leave policy for leave', 'Allows authorized users to leave policy for leave.', ['admin', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case LeavesLeavePolicy = 'leaves.leave.policy';
    #[PermissionDefinition('leaves', 'Leave remarks for leave', 'Allows authorized users to leave remarks for leave.', ['accounts', 'admin', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case LeavesLeaveRemarks = 'leaves.leave.remarks';
    #[PermissionDefinition('leaves', 'Request info for leave', 'Allows authorized users to request info for leave.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case LeavesLeaveRequestInfo = 'leaves.leave.request_info';
    #[PermissionDefinition('leaves', 'Sanction wfh for leave', 'Allows authorized users to sanction wfh for leave.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case LeavesLeaveSanctionWfh = 'leaves.leave.sanction_wfh';
    #[PermissionDefinition('leaves', 'Read assignable leave types for quotas', 'Read the leave types available for quota allocation.', ['accounts', 'admin', 'hr'])]
    case LeavesLeaveQuotaCreate = 'leaves.leave_quota.create';
    #[PermissionDefinition('leaves', 'List leave quota', 'Allows authorized users to list leave quota.', ['accounts', 'admin', 'hr'])]
    case LeavesLeaveQuotaIndex = 'leaves.leave_quota.index';
    #[PermissionDefinition('leaves', 'Leave quota log for leave quota', 'Allows authorized users to leave quota log for leave quota.', ['accounts', 'admin', 'hr'])]
    case LeavesLeaveQuotaLogs = 'leaves.leave_quota.logs';
    #[PermissionDefinition('leaves', 'Filter logs for leave quota', 'Allows authorized users to filter logs for leave quota.', ['accounts', 'admin', 'hr'])]
    case LeavesLeaveQuotaLogsFilter = 'leaves.leave_quota.logs.filter';
    #[PermissionDefinition('leaves', 'Leave quota reset for leave quota', 'Allows authorized users to leave quota reset for leave quota.', ['accounts', 'admin', 'hr'])]
    case LeavesLeaveQuotaReset = 'leaves.leave_quota.reset';
    #[PermissionDefinition('leaves', 'Create leave quota', 'Allows authorized users to create leave quota.', ['accounts', 'admin', 'hr'])]
    case LeavesLeaveQuotaStore = 'leaves.leave_quota.store';
    #[PermissionDefinition('leaves', 'List leave type', 'Allows authorized users to list leave type.', ['admin', 'hr'])]
    case LeavesLeaveTypeIndex = 'leaves.leave_type.index';
    #[PermissionDefinition('leaves', 'Create leave type', 'Allows authorized users to create leave type.', ['admin', 'hr'])]
    case LeavesLeaveTypeStore = 'leaves.leave_type.store';
    #[PermissionDefinition('leaves', 'Toggle status for leave type', 'Allows authorized users to toggle status for leave type.', ['admin', 'hr'])]
    case LeavesLeaveTypeToggleStatus = 'leaves.leave_type.toggle_status';
    #[PermissionDefinition('leaves', 'Update leave type', 'Allows authorized users to update leave type.', ['admin', 'hr'])]
    case LeavesLeaveTypeUpdate = 'leaves.leave_type.update';
    #[PermissionDefinition('leaves', 'Change status for leave', 'Allows authorized users to change status for leave.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case LeavesChangeStatus = 'leaves.leaves.change_status';
    #[PermissionDefinition('leaves', 'Read leave application options', 'Read eligible leave types, discretionary dates, and applicable employee choices.', ['accounts', 'admin', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case LeavesApplicationOptions = 'leaves.leaves.create';
    #[PermissionDefinition('leaves', 'Delete leave', 'Allows authorized users to delete leave.', ['accounts', 'admin', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case LeavesDestroy = 'leaves.leaves.destroy';
    #[PermissionDefinition('leaves', 'List leave', 'Allows authorized users to list leave.', ['accounts', 'admin', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case LeavesIndex = 'leaves.leaves.index';
    #[PermissionDefinition('leaves', 'View leave', 'Allows authorized users to view leave.', ['accounts', 'admin', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case LeavesShow = 'leaves.leaves.show';
    #[PermissionDefinition('leaves', 'Create leave', 'Allows authorized users to create leave.', ['accounts', 'admin', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case LeavesStore = 'leaves.leaves.store';
    #[PermissionDefinition('leaves', 'Update leave', 'Allows authorized users to update leave.', ['accounts', 'admin', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case LeavesUpdate = 'leaves.leaves.update';
    #[PermissionDefinition('leaves', 'Change status for leave approval', 'Allows authorized users to change status for leave approval.', ['admin', 'general-manager', 'hr', 'manager', 'sub-manager'])]
    case LeavesManagerLeaveChangeStatus = 'leaves.manager.leave.change_status';
    #[PermissionDefinition('leaves', 'Get current quota for leave approval', 'Allows authorized users to get current quota for leave approval.', ['admin', 'general-manager', 'hr', 'manager', 'sub-manager'])]
    case LeavesManagerLeaveGetCurrentQuota = 'leaves.manager.leave.get_current_quota';
    #[PermissionDefinition('leaves', 'Notify employee for leave approval', 'Allows authorized users to notify employee for leave approval.', ['admin', 'general-manager', 'hr', 'manager', 'sub-manager'])]
    case LeavesManagerLeaveNotifyEmployee = 'leaves.manager.leave.notify_employee';
    #[PermissionDefinition('leaves', 'Request info for leave approval', 'Allows authorized users to request info for leave approval.', ['admin', 'general-manager', 'hr', 'manager', 'sub-manager'])]
    case LeavesManagerLeaveRequestInfo = 'leaves.manager.leave.request_info';
    #[PermissionDefinition('leaves', 'Sanction wfh for leave approval', 'Allows authorized users to sanction wfh for leave approval.', ['admin', 'general-manager', 'hr', 'manager', 'sub-manager'])]
    case LeavesManagerLeaveSanctionWfh = 'leaves.manager.leave.sanction_wfh';
    #[PermissionDefinition('leaves', 'List leave approval', 'Allows authorized users to list leave approval.', ['admin', 'general-manager', 'hr', 'manager', 'sub-manager'])]
    case LeavesManagerLeaves = 'leaves.manager.leaves';
    #[PermissionDefinition('leaves', 'Monthly leave quota for leave quota', 'Allows authorized users to monthly leave quota for leave quota.', ['accounts', 'admin', 'hr'])]
    case LeavesMonthlyLeaveQuotaCreate = 'leaves.monthly_leave_quota.create';
    #[PermissionDefinition('leaves', 'Store monthly leave for leave quota', 'Allows authorized users to store monthly leave for leave quota.', ['accounts', 'admin', 'hr'])]
    case LeavesMonthlyLeaveQuotaStore = 'leaves.monthly_leave_quota.store';

    // Salaries
    #[PermissionDefinition('salaries', 'Read creation options for salary bifurcation master', 'Allows authorized users to read creation options for salary bifurcation master.', ['admin'])]
    case SalariesAdminSalaryBifurcationMasterCreate = 'salaries.admin.salary_bifurcation_master.create';
    #[PermissionDefinition('salaries', 'Delete salary bifurcation master', 'Allows authorized users to delete salary bifurcation master.', ['admin'])]
    case SalariesAdminSalaryBifurcationMasterDestroy = 'salaries.admin.salary_bifurcation_master.destroy';
    #[PermissionDefinition('salaries', 'Read edit details for salary bifurcation master', 'Allows authorized users to read edit details for salary bifurcation master.', ['admin'])]
    case SalariesAdminSalaryBifurcationMasterEdit = 'salaries.admin.salary_bifurcation_master.edit';
    #[PermissionDefinition('salaries', 'List salary bifurcation master', 'Allows authorized users to list salary bifurcation master.', ['admin'])]
    case SalariesAdminSalaryBifurcationMasterIndex = 'salaries.admin.salary_bifurcation_master.index';
    #[PermissionDefinition('salaries', 'Show admin', 'Allows GET /api/v1/admin/salary-bifurcation-masters/{id}.', ['admin'])]
    case SalariesAdminSalaryBifurcationMasterShow = 'salaries.admin.salary_bifurcation_master.show';
    #[PermissionDefinition('salaries', 'Create salary bifurcation master', 'Allows authorized users to create salary bifurcation master.', ['admin'])]
    case SalariesAdminSalaryBifurcationMasterStore = 'salaries.admin.salary_bifurcation_master.store';
    #[PermissionDefinition('salaries', 'Update salary bifurcation master', 'Allows authorized users to update salary bifurcation master.', ['admin'])]
    case SalariesAdminSalaryBifurcationMasterUpdate = 'salaries.admin.salary_bifurcation_master.update';
    #[PermissionDefinition('salaries', 'Store monthlysalary for salary', 'Allows authorized users to store monthlysalary for salary.', ['accounts', 'admin', 'hr'])]
    case SalariesMonthlySalaryStore = 'salaries.monthly_salary.store';
    #[PermissionDefinition('salaries', 'Bank sheet export for salary', 'Allows authorized users to bank sheet export for salary.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryBankSheetExport = 'salaries.salary.bank_sheet.export';
    #[PermissionDefinition('salaries', 'Read creation options for salary', 'Allows authorized users to read creation options for salary.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryCreate = 'salaries.salary.create';
    #[PermissionDefinition('salaries', 'Delete salary', 'Allows authorized users to delete salary.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryDelete = 'salaries.salary.delete';
    #[PermissionDefinition('salaries', 'Delete salary payment for salary', 'Allows authorized users to delete salary payment for salary.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryDeleteSalaryPayment = 'salaries.salary.delete_salary_payment';
    #[PermissionDefinition('salaries', 'Salary display for dashboard', 'Allows authorized users to salary display for dashboard.', ['admin', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case SalariesSalaryDisplay = 'salaries.salary.display';
    #[PermissionDefinition('salaries', 'Download report for salary', 'Allows authorized users to download report for salary.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryDownloadReport = 'salaries.salary.download_report';
    #[PermissionDefinition('salaries', 'Read edit details for salary', 'Allows authorized users to read edit details for salary.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryEdit = 'salaries.salary.edit';
    #[PermissionDefinition('salaries', 'Fetch records for salary', 'Allows authorized users to fetch records for salary.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryFetchRecords = 'salaries.salary.fetch_records';
    #[PermissionDefinition('salaries', 'Fetch retentions for salary', 'Allows authorized users to fetch retentions for salary.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryFetchRetentions = 'salaries.salary.fetch_retentions';
    #[PermissionDefinition('salaries', 'Fetch salary payments for salary', 'Allows authorized users to fetch salary payments for salary.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryFetchSalaryPayments = 'salaries.salary.fetch_salary_payments';
    #[PermissionDefinition('salaries', 'Filter for salary', 'Allows authorized users to filter for salary.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryFilter = 'salaries.salary.filter';
    #[PermissionDefinition('salaries', 'Filter retention report for salary', 'Allows authorized users to filter retention report for salary.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryFilterRetentionReport = 'salaries.salary.filter_retention_report';
    #[PermissionDefinition('salaries', 'List salary', 'Allows authorized users to list salary.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryIndex = 'salaries.salary.index';
    #[PermissionDefinition('salaries', 'Old salary create for salary', 'Allows authorized users to old salary create for salary.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryOldCreate = 'salaries.salary.old_create';
    #[PermissionDefinition('salaries', 'Print for salary', 'Allows authorized users to print for salary.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryPrint = 'salaries.salary.print';
    #[PermissionDefinition('salaries', 'Print salary pdf for dashboard', 'Allows authorized users to print salary pdf for dashboard.', ['admin', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case SalariesSalaryPrintPdf = 'salaries.salary.print_pdf';
    #[PermissionDefinition('salaries', 'Retention report for salary', 'Allows authorized users to retention report for salary.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryRetentionReport = 'salaries.salary.retention_report';
    #[PermissionDefinition('salaries', 'Create salary', 'Allows authorized users to create salary.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryStore = 'salaries.salary.store';
    #[PermissionDefinition('salaries', 'Toggle status for salary', 'Allows authorized users to toggle status for salary.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryToggleStatus = 'salaries.salary.toggle_status';
    #[PermissionDefinition('salaries', 'Update salary', 'Allows authorized users to update salary.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryUpdate = 'salaries.salary.update';
    #[PermissionDefinition('salaries', 'View salary', 'Allows authorized users to view salary.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryView = 'salaries.salary.view';
    #[PermissionDefinition('salaries', 'List salary bifurcation', 'Allows authorized users to list salary bifurcation.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryBifurcationArchived = 'salaries.salary_bifurcation.archived';
    #[PermissionDefinition('salaries', 'List salary bifurcation', 'Allows authorized users to list salary bifurcation.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryBifurcationArchivedEmployees = 'salaries.salary_bifurcation.archived_employees';
    #[PermissionDefinition('salaries', 'Read creation options for salary bifurcation', 'Allows authorized users to read creation options for salary bifurcation.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryBifurcationCreate = 'salaries.salary_bifurcation.create';
    #[PermissionDefinition('salaries', 'Create for employee for salary bifurcation', 'Allows authorized users to create for employee for salary bifurcation.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryBifurcationCreateForEmployee = 'salaries.salary_bifurcation.create_for_employee';
    #[PermissionDefinition('salaries', 'Delete salary bifurcation', 'Allows authorized users to delete salary bifurcation.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryBifurcationDestroy = 'salaries.salary_bifurcation.destroy';
    #[PermissionDefinition('salaries', 'Read edit details for salary bifurcation', 'Allows authorized users to read edit details for salary bifurcation.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryBifurcationEdit = 'salaries.salary_bifurcation.edit';
    #[PermissionDefinition('salaries', 'Fetch salary for salary bifurcation', 'Allows authorized users to fetch salary for salary bifurcation.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryBifurcationFetchSalary = 'salaries.salary_bifurcation.fetch_salary';
    #[PermissionDefinition('salaries', 'Filter for salary bifurcation', 'Allows authorized users to filter for salary bifurcation.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryBifurcationFilter = 'salaries.salary_bifurcation.filter';
    #[PermissionDefinition('salaries', 'List salary bifurcation', 'Allows authorized users to list salary bifurcation.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryBifurcationIndex = 'salaries.salary_bifurcation.index';
    #[PermissionDefinition('salaries', 'Create salary bifurcation', 'Allows authorized users to create salary bifurcation.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryBifurcationStore = 'salaries.salary_bifurcation.store';
    #[PermissionDefinition('salaries', 'Update salary bifurcation', 'Allows authorized users to update salary bifurcation.', ['accounts', 'admin', 'hr'])]
    case SalariesSalaryBifurcationUpdate = 'salaries.salary_bifurcation.update';
    #[PermissionDefinition('salaries', 'Salary bifurcation master manage', 'Allows the salary bifurcation master manage operation within salaries.', ['admin'])]
    case SalaryBifurcationMasterManage = 'salary.bifurcation_master.manage';
    #[PermissionDefinition('salaries', 'Salary bifurcation delete', 'Allows the salary bifurcation delete operation within salaries.', ['admin'])]
    case SalaryBifurcationDelete = 'salary_bifurcation.delete';
    #[PermissionDefinition('salaries', 'Salary bifurcation create', 'Allows the salary bifurcation create operation within salaries.', ['accounts', 'admin', 'hr'])]
    case SalaryBifurcationCreate = 'salary_bifurcation_create';
    #[PermissionDefinition('salaries', 'Salary bifurcation read', 'Allows the salary bifurcation read operation within salaries.', ['accounts', 'admin', 'hr'])]
    case SalaryBifurcationRead = 'salary_bifurcation_read';
    #[PermissionDefinition('salaries', 'Salary bifurcation update', 'Allows the salary bifurcation update operation within salaries.', ['accounts', 'admin', 'hr'])]
    case SalaryBifurcationUpdate = 'salary_bifurcation_update';
    #[PermissionDefinition('salaries', 'Salary create', 'Allows the salary create operation within salaries.', ['accounts', 'admin', 'hr'])]
    case SalaryCreate = 'salary_create';
    #[PermissionDefinition('salaries', 'Salary delete', 'Allows the salary delete operation within salaries.', ['admin', 'hr'])]
    case SalaryDelete = 'salary_delete';
    #[PermissionDefinition('salaries', 'Salary read', 'Allows the salary read operation within salaries.', ['accounts', 'admin', 'hr'])]
    case SalaryRead = 'salary_read';
    #[PermissionDefinition('salaries', 'Salary update', 'Allows the salary update operation within salaries.', ['accounts', 'admin', 'hr'])]
    case SalaryUpdate = 'salary_update';
    #[PermissionDefinition('salaries', 'Salary view', 'Allows the salary view operation within salaries.', ['accounts', 'admin', 'employee', 'hr', 'intern', 'manager'])]
    case SalaryView = 'salary_view';

    // Assets
    #[PermissionDefinition('assets', 'Asset create', 'Allows the asset create operation within assets.', ['admin', 'hr'])]
    case AssetCreate = 'asset_create';
    #[PermissionDefinition('assets', 'Asset read', 'Allows the asset read operation within assets.', ['admin', 'hr'])]
    case AssetRead = 'asset_read';
    #[PermissionDefinition('assets', 'Asset recover', 'Allows the asset recover operation within assets.', ['admin', 'hr'])]
    case AssetRecover = 'asset_recover';
    #[PermissionDefinition('assets', 'Asset type create', 'Allows the asset type create operation within assets.', ['admin'])]
    case AssetTypeCreate = 'asset_type_create';
    #[PermissionDefinition('assets', 'Asset type read', 'Allows the asset type read operation within assets.', ['admin'])]
    case AssetTypeRead = 'asset_type_read';
    #[PermissionDefinition('assets', 'Asset type update', 'Allows the asset type update operation within assets.', ['admin'])]
    case AssetTypeUpdate = 'asset_type_update';
    #[PermissionDefinition('assets', 'Asset update', 'Allows the asset update operation within assets.', ['admin'])]
    case AssetUpdate = 'asset_update';
    #[PermissionDefinition('assets', 'Assign asset for asset type', 'Allows authorized users to assign asset for asset type.', ['admin'])]
    case AssetsAssetAssignAsset = 'assets.asset.assign_asset';
    #[PermissionDefinition('assets', 'Read creation options for asset', 'Allows authorized users to read creation options for asset.', ['admin', 'hr'])]
    case AssetsAssetCreate = 'assets.asset.create';
    #[PermissionDefinition('assets', 'Create repair expense for asset', 'Allows authorized users to create repair expense for asset.', ['admin', 'hr'])]
    case AssetsAssetCreateRepairExpense = 'assets.asset.create_repair_expense';
    #[PermissionDefinition('assets', 'Read edit details for asset', 'Allows authorized users to read edit details for asset.', ['admin', 'hr'])]
    case AssetsAssetEdit = 'assets.asset.edit';
    #[PermissionDefinition('assets', 'Edit repair expenses for asset', 'Allows authorized users to edit repair expenses for asset.', ['admin', 'hr'])]
    case AssetsAssetEditRepairExpenses = 'assets.asset.edit_repair_expenses';
    #[PermissionDefinition('assets', 'Fetch asset stock for asset', 'Allows authorized users to fetch asset stock for asset.', ['admin', 'hr'])]
    case AssetsAssetFetchAssetStock = 'assets.asset.fetch_asset_stock';
    #[PermissionDefinition('assets', 'Fetch asset type for asset', 'Allows authorized users to fetch asset type for asset.', ['admin', 'hr'])]
    case AssetsAssetFetchAssetType = 'assets.asset.fetch_asset_type';
    #[PermissionDefinition('assets', 'List asset', 'Allows authorized users to list asset.', ['admin', 'hr'])]
    case AssetsAssetIndex = 'assets.asset.index';
    #[PermissionDefinition('assets', 'Mark consumed for asset', 'Allows authorized users to mark consumed for asset.', ['admin', 'hr'])]
    case AssetsAssetMarkConsumed = 'assets.asset.mark_consumed';
    #[PermissionDefinition('assets', 'Recover for asset', 'Allows authorized users to recover for asset.', ['admin', 'hr'])]
    case AssetsAssetRecover = 'assets.asset.recover';
    #[PermissionDefinition('assets', 'Repair expenses for asset', 'Allows authorized users to repair expenses for asset.', ['admin', 'hr'])]
    case AssetsAssetRepairExpenses = 'assets.asset.repair_expenses';
    #[PermissionDefinition('assets', 'Create asset', 'Allows authorized users to create asset.', ['admin', 'hr'])]
    case AssetsAssetStore = 'assets.asset.store';
    #[PermissionDefinition('assets', 'Togglestatus asset', 'Allows POST /api/v1/asset/toggle-status.', ['admin', 'hr', 'general-manager'])]
    case AssetsAssetToggleStatus = 'assets.asset.toggle_status';
    #[PermissionDefinition('assets', 'Update asset', 'Allows authorized users to update asset.', ['admin', 'hr'])]
    case AssetsAssetUpdate = 'assets.asset.update';
    #[PermissionDefinition('assets', 'Update repair expenses for asset', 'Allows authorized users to update repair expenses for asset.', ['admin', 'hr'])]
    case AssetsAssetUpdateRepairExpenses = 'assets.asset.update_repair_expenses';
    #[PermissionDefinition('assets', 'Read creation options for asset type', 'Allows authorized users to read creation options for asset type.', ['admin'])]
    case AssetsAssetTypeCreate = 'assets.asset_type.create';
    #[PermissionDefinition('assets', 'Read edit details for asset type', 'Allows authorized users to read edit details for asset type.', ['admin'])]
    case AssetsAssetTypeEdit = 'assets.asset_type.edit';
    #[PermissionDefinition('assets', 'Fetch asset code for asset type', 'Allows authorized users to fetch asset code for asset type.', ['admin'])]
    case AssetsAssetTypeFetchAssetCode = 'assets.asset_type.fetch_asset_code';
    #[PermissionDefinition('assets', 'Fetch stock list for asset type', 'Allows authorized users to fetch stock list for asset type.', ['admin'])]
    case AssetsAssetTypeFetchStockList = 'assets.asset_type.fetch_stock_list';
    #[PermissionDefinition('assets', 'List asset type', 'Allows authorized users to list asset type.', ['admin'])]
    case AssetsAssetTypeIndex = 'assets.asset_type.index';
    #[PermissionDefinition('assets', 'Mark repaired for asset type', 'Allows authorized users to mark repaired for asset type.', ['admin'])]
    case AssetsAssetTypeMarkRepaired = 'assets.asset_type.mark_repaired';
    #[PermissionDefinition('assets', 'Stock in for asset type', 'Allows authorized users to stock in for asset type.', ['admin'])]
    case AssetsAssetTypeStockIn = 'assets.asset_type.stock_in';
    #[PermissionDefinition('assets', 'Create asset type', 'Allows authorized users to create asset type.', ['admin'])]
    case AssetsAssetTypeStore = 'assets.asset_type.store';
    #[PermissionDefinition('assets', 'Toggle status for asset type', 'Allows authorized users to toggle status for asset type.', ['admin'])]
    case AssetsAssetTypeToggleStatus = 'assets.asset_type.toggle_status';
    #[PermissionDefinition('assets', 'Update asset type', 'Allows authorized users to update asset type.', ['admin'])]
    case AssetsAssetTypeUpdate = 'assets.asset_type.update';
    #[PermissionDefinition('assets', 'Update stock details for asset type', 'Allows authorized users to update stock details for asset type.', ['admin'])]
    case AssetsAssetTypeUpdateStockDetails = 'assets.asset_type.update_stock_details';
    #[PermissionDefinition('assets', 'Assigned assets for dashboard', 'Allows authorized users to assigned assets for dashboard.', ['accounts', 'admin', 'employee', 'general-manager', 'hr', 'intern', 'manager', 'sales'])]
    case AssetsAssignedAssets = 'assets.assigned_assets';
    #[PermissionDefinition('assets', 'Mark consumed for dashboard', 'Allows authorized users to mark consumed for dashboard.', ['accounts', 'admin', 'employee', 'general-manager', 'hr', 'intern', 'manager', 'sales'])]
    case AssetsMarkAssetConsumed = 'assets.mark_asset_consumed';

    // Users
    #[PermissionDefinition('users', 'User create', 'Allows the user create operation within users and roles.', ['admin'])]
    case UserCreate = 'user_create';
    #[PermissionDefinition('users', 'User delete', 'Allows the user delete operation within users and roles.', ['admin'])]
    case UserDelete = 'user_delete';
    #[PermissionDefinition('users', 'User force delete', 'Allows the user force delete operation within users and roles.', ['admin'])]
    case UserForceDelete = 'user_force_delete';
    #[PermissionDefinition('users', 'User read', 'Allows the user read operation within users and roles.', ['admin'])]
    case UserRead = 'user_read';
    #[PermissionDefinition('users', 'User role', 'Allows the user role operation within users and roles.', ['admin'])]
    case UserRole = 'user_role';
    #[PermissionDefinition('users', 'Assign any user role', 'Delegate roles across the permission catalog.', ['admin'])]
    case UsersAssignAnyRole = 'users.role.assign_any';
    #[PermissionDefinition('users', 'User update', 'Allows the user update operation within users and roles.', ['admin'])]
    case UserUpdate = 'user_update';
    #[PermissionDefinition('users', 'Read creation options for permission', 'Allows authorized users to read creation options for permission.', ['admin'])]
    case UsersPermissionCreate = 'users.permission.create';
    #[PermissionDefinition('users', 'Read edit details for permission', 'Allows authorized users to read edit details for permission.', ['admin'])]
    case UsersPermissionEdit = 'users.permission.edit';
    #[PermissionDefinition('users', 'List permission', 'Allows authorized users to list permission.', ['admin'])]
    case UsersPermissionIndex = 'users.permission.index';
    #[PermissionDefinition('users', 'Create permission', 'Allows authorized users to create permission.', ['admin'])]
    case UsersPermissionStore = 'users.permission.store';
    #[PermissionDefinition('users', 'Update permission', 'Allows authorized users to update permission.', ['admin'])]
    case UsersPermissionUpdate = 'users.permission.update';
    #[PermissionDefinition('users', 'Read creation options for role', 'Allows authorized users to read creation options for role.', ['admin'])]
    case UsersRoleCreate = 'users.role.create';
    #[PermissionDefinition('users', 'Read edit details for role', 'Allows authorized users to read edit details for role.', ['admin'])]
    case UsersRoleEdit = 'users.role.edit';
    #[PermissionDefinition('users', 'Fetch permission for role', 'Allows authorized users to fetch permission for role.', ['admin'])]
    case UsersRoleFetchPermission = 'users.role.fetch_permission';
    #[PermissionDefinition('users', 'List role', 'Allows authorized users to list role.', ['admin'])]
    case UsersRoleIndex = 'users.role.index';
    #[PermissionDefinition('users', 'Create role', 'Allows authorized users to create role.', ['admin'])]
    case UsersRoleStore = 'users.role.store';
    #[PermissionDefinition('users', 'Update role', 'Allows authorized users to update role.', ['admin'])]
    case UsersRoleUpdate = 'users.role.update';
    #[PermissionDefinition('users', 'Assign role for user', 'Allows authorized users to assign role for user.', ['admin'])]
    case UsersUserAssignrole = 'users.user.assignrole';
    #[PermissionDefinition('users', 'Read creation options for user', 'Allows authorized users to read creation options for user.', ['admin'])]
    case UsersUserCreate = 'users.user.create';
    #[PermissionDefinition('users', 'Delete user', 'Allows authorized users to delete user.', ['admin'])]
    case UsersUserDestroy = 'users.user.destroy';
    #[PermissionDefinition('users', 'Read edit details for user', 'Allows authorized users to read edit details for user.', ['admin'])]
    case UsersUserEdit = 'users.user.edit';
    #[PermissionDefinition('users', 'Force delete for user', 'Allows authorized users to force delete for user.', ['admin'])]
    case UsersUserForceDelete = 'users.user.force_delete';
    #[PermissionDefinition('users', 'List user', 'Allows authorized users to list user.', ['admin'])]
    case UsersUserIndex = 'users.user.index';
    #[PermissionDefinition('users', 'Revoke role for user', 'Allows authorized users to revoke role for user.', ['admin'])]
    case UsersUserRevokerole = 'users.user.revokerole';
    #[PermissionDefinition('users', 'View user', 'Allows authorized users to view user.', ['admin'])]
    case UsersUserShow = 'users.user.show';
    #[PermissionDefinition('users', 'Create user', 'Allows authorized users to create user.', ['admin'])]
    case UsersUserStore = 'users.user.store';
    #[PermissionDefinition('users', 'Update user', 'Allows authorized users to update user.', ['admin'])]
    case UsersUserUpdate = 'users.user.update';

    // Project
    #[PermissionDefinition('project', 'Milestone change status', 'Allows the milestone change status operation within projects.', ['admin', 'manager'])]
    case MilestoneChangeStatus = 'milestone_change_status';
    #[PermissionDefinition('project', 'Milestone create', 'Allows the milestone create operation within projects.', ['admin', 'manager'])]
    case MilestoneCreate = 'milestone_create';
    #[PermissionDefinition('project', 'Milestone delete', 'Allows the milestone delete operation within projects.', ['admin', 'manager'])]
    case MilestoneDelete = 'milestone_delete';
    #[PermissionDefinition('project', 'Milestone read', 'Allows the milestone read operation within projects.', ['admin', 'manager'])]
    case MilestoneRead = 'milestone_read';
    #[PermissionDefinition('project', 'Milestone update', 'Allows the milestone update operation within projects.', ['admin', 'manager'])]
    case MilestoneUpdate = 'milestone_update';
    #[PermissionDefinition('project', 'Mis report export', 'Allows the mis report export operation within projects.', ['admin'])]
    case MisReportExport = 'mis_report_export';
    #[PermissionDefinition('project', 'Mission create', 'Allows the mission create operation within projects.', ['admin'])]
    case MissionCreate = 'mission_create';
    #[PermissionDefinition('project', 'Mission read', 'Allows the mission read operation within projects.', ['admin'])]
    case MissionRead = 'mission_read';
    #[PermissionDefinition('project', 'Mission update', 'Allows the mission update operation within projects.', ['admin'])]
    case MissionUpdate = 'mission_update';
    #[PermissionDefinition('project', 'Mission view', 'Allows the mission view operation within projects.', ['admin', 'employee', 'intern', 'manager'])]
    case MissionView = 'mission_view';
    #[PermissionDefinition('project', 'Poa create', 'Allows the poa create operation within projects.', ['admin', 'manager'])]
    case PoaCreate = 'poa_create';
    #[PermissionDefinition('project', 'Poa delete', 'Allows the poa delete operation within projects.', ['admin', 'manager'])]
    case PoaDelete = 'poa_delete';
    #[PermissionDefinition('project', 'Poa read', 'Allows the poa read operation within projects.', ['admin', 'manager'])]
    case PoaRead = 'poa_read';
    #[PermissionDefinition('project', 'Poa read all', 'Allows the poa read all operation within projects.', ['admin'])]
    case PoaReadAll = 'poa_read_all';
    #[PermissionDefinition('project', 'Poa update', 'Allows the poa update operation within projects.', ['admin', 'manager'])]
    case PoaUpdate = 'poa_update';
    #[PermissionDefinition('project', 'Read creation options for task', 'Allows authorized users to read creation options for task.', ['admin'])]
    case ProjectAdminTaskCreate = 'project.admin.task.create';
    #[PermissionDefinition('project', 'Delete task', 'Allows authorized users to delete task.', ['admin'])]
    case ProjectAdminTaskDestroy = 'project.admin.task.destroy';
    #[PermissionDefinition('project', 'Read edit details for task', 'Allows authorized users to read edit details for task.', ['admin'])]
    case ProjectAdminTaskEdit = 'project.admin.task.edit';
    #[PermissionDefinition('project', 'Fetch employees for task', 'Allows authorized users to fetch employees for task.', ['admin'])]
    case ProjectAdminTaskFetchEmployee = 'project.admin.task.fetch_employee';
    #[PermissionDefinition('project', 'Filter for task', 'Allows authorized users to filter for task.', ['admin'])]
    case ProjectAdminTaskFilter = 'project.admin.task.filter';
    #[PermissionDefinition('project', 'List task', 'Allows authorized users to list task.', ['admin'])]
    case ProjectAdminTaskIndex = 'project.admin.task.index';
    #[PermissionDefinition('project', 'Create task', 'Allows authorized users to create task.', ['admin'])]
    case ProjectAdminTaskStore = 'project.admin.task.store';
    #[PermissionDefinition('project', 'Update task', 'Allows authorized users to update task.', ['admin'])]
    case ProjectAdminTaskUpdate = 'project.admin.task.update';
    #[PermissionDefinition('project', 'View task', 'Allows authorized users to view task.', ['admin'])]
    case ProjectAdminTaskView = 'project.admin.task.view';
    #[PermissionDefinition('project', 'Project report for project', 'Allows authorized users to project report for project.', ['admin', 'manager'])]
    case ProjectAllProjectReport = 'project.all_project.report';
    #[PermissionDefinition('project', 'Filter project expenses for project', 'Allows authorized users to filter project expenses for project.', ['admin'])]
    case ProjectFilterProjectExpenses = 'project.filter.project_expenses';
    #[PermissionDefinition('project', 'Read creation options for task', 'Allows authorized users to read creation options for task.', ['admin', 'manager'])]
    case ProjectManagerTaskCreate = 'project.manager.task.create';
    #[PermissionDefinition('project', 'Delete task', 'Allows authorized users to delete task.', ['admin'])]
    case ProjectManagerTaskDestroy = 'project.manager.task.destroy';
    #[PermissionDefinition('project', 'Read edit details for task', 'Allows authorized users to read edit details for task.', ['admin', 'manager'])]
    case ProjectManagerTaskEdit = 'project.manager.task.edit';
    #[PermissionDefinition('project', 'Filter for task', 'Allows authorized users to filter for task.', ['admin', 'manager'])]
    case ProjectManagerTaskFilter = 'project.manager.task.filter';
    #[PermissionDefinition('project', 'List task', 'Allows authorized users to list task.', ['admin', 'manager'])]
    case ProjectManagerTaskIndex = 'project.manager.task.index';
    #[PermissionDefinition('project', 'Create task', 'Allows authorized users to create task.', ['admin', 'manager'])]
    case ProjectManagerTaskStore = 'project.manager.task.store';
    #[PermissionDefinition('project', 'Update task', 'Allows authorized users to update task.', ['admin', 'manager'])]
    case ProjectManagerTaskUpdate = 'project.manager.task.update';
    #[PermissionDefinition('project', 'View task', 'Allows authorized users to view task.', ['admin', 'manager'])]
    case ProjectManagerTaskView = 'project.manager.task.view';
    #[PermissionDefinition('project', 'Change status for milestone', 'Allows authorized users to change status for milestone.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectMilestoneChangeStatus = 'project.milestone.change_status';
    #[PermissionDefinition('project', 'Read creation options for milestone', 'Allows authorized users to read creation options for milestone.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectMilestoneCreate = 'project.milestone.create';
    #[PermissionDefinition('project', 'Delete milestone', 'Allows authorized users to delete milestone.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectMilestoneDestroy = 'project.milestone.destroy';
    #[PermissionDefinition('project', 'Read edit details for milestone', 'Allows authorized users to read edit details for milestone.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectMilestoneEdit = 'project.milestone.edit';
    #[PermissionDefinition('project', 'Filter milestone', 'Allows POST /api/v1/milestone/filter.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectMilestoneFilter = 'project.milestone.filter';
    #[PermissionDefinition('project', 'List milestone', 'Allows authorized users to list milestone.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectMilestoneIndex = 'project.milestone.index';
    #[PermissionDefinition('project', 'View milestone', 'Allows authorized users to view milestone.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectMilestoneShow = 'project.milestone.show';
    #[PermissionDefinition('project', 'Create milestone', 'Allows authorized users to create milestone.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectMilestoneStore = 'project.milestone.store';
    #[PermissionDefinition('project', 'Update milestone', 'Allows authorized users to update milestone.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectMilestoneUpdate = 'project.milestone.update';
    #[PermissionDefinition('project', 'View milestone', 'Allows authorized users to view milestone.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectMilestoneView = 'project.milestone.view';
    #[PermissionDefinition('project', 'Change status for mission', 'Allows authorized users to change status for mission.', ['admin'])]
    case ProjectMissionChangeStatus = 'project.mission.change_status';
    #[PermissionDefinition('project', 'Read creation options for mission', 'Allows authorized users to read creation options for mission.', ['admin'])]
    case ProjectMissionCreate = 'project.mission.create';
    #[PermissionDefinition('project', 'Read edit details for mission', 'Allows authorized users to read edit details for mission.', ['admin'])]
    case ProjectMissionEdit = 'project.mission.edit';
    #[PermissionDefinition('project', 'Fetch details for mission', 'Allows authorized users to fetch details for mission.', ['admin', 'employee', 'intern', 'manager'])]
    case ProjectMissionFetchDetails = 'project.mission.fetch_details';
    #[PermissionDefinition('project', 'Filter for mission', 'Allows authorized users to filter for mission.', ['admin'])]
    case ProjectMissionFilter = 'project.mission.filter';
    #[PermissionDefinition('project', 'List mission', 'Allows authorized users to list mission.', ['admin'])]
    case ProjectMissionIndex = 'project.mission.index';
    #[PermissionDefinition('project', 'Lancers for mission', 'Allows authorized users to lancers for mission.', ['admin'])]
    case ProjectMissionLancers = 'project.mission.lancers';
    #[PermissionDefinition('project', 'Create mission', 'Allows authorized users to create mission.', ['admin'])]
    case ProjectMissionStore = 'project.mission.store';
    #[PermissionDefinition('project', 'Update mission', 'Allows authorized users to update mission.', ['admin'])]
    case ProjectMissionUpdate = 'project.mission.update';
    #[PermissionDefinition('project', 'View mission', 'Allows authorized users to view mission.', ['admin', 'employee', 'intern', 'manager'])]
    case ProjectMissionView = 'project.mission.view';
    #[PermissionDefinition('project', 'Add to agenda for poa', 'Allows authorized users to add to agenda for poa.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectPoaDailyAddToAgenda = 'project.poa.daily.add_to_agenda';
    #[PermissionDefinition('project', 'Read creation options for poa', 'Allows authorized users to read creation options for poa.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectPoaDailyCreate = 'project.poa.daily.create';
    #[PermissionDefinition('project', 'Delete poa', 'Allows authorized users to delete poa.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectPoaDailyDelete = 'project.poa.daily.delete';
    #[PermissionDefinition('project', 'Read edit details for poa', 'Allows authorized users to read edit details for poa.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectPoaDailyEdit = 'project.poa.daily.edit';
    #[PermissionDefinition('project', 'List poa', 'Allows authorized users to list poa.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectPoaDailyIndex = 'project.poa.daily.index';
    #[PermissionDefinition('project', 'Create poa', 'Allows authorized users to create poa.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectPoaDailyStore = 'project.poa.daily.store';
    #[PermissionDefinition('project', 'Update poa', 'Allows authorized users to update poa.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectPoaDailyUpdate = 'project.poa.daily.update';
    #[PermissionDefinition('project', 'View poa', 'Allows authorized users to view poa.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectPoaDailyView = 'project.poa.daily.view';
    #[PermissionDefinition('project', 'Fetch members for poa', 'Allows authorized users to fetch members for poa.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectPoaFetchMembers = 'project.poa.fetch_members';
    #[PermissionDefinition('project', 'Mail report for poa', 'Allows authorized users to mail report for poa.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectPoaMailReport = 'project.poa.mail_report';
    #[PermissionDefinition('project', 'Weekly create for poa', 'Allows authorized users to weekly create for poa.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectPoaWeeklyCreate = 'project.poa.weekly.create';
    #[PermissionDefinition('project', 'Weekly destroy for poa', 'Allows authorized users to weekly destroy for poa.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectPoaWeeklyDelete = 'project.poa.weekly.delete';
    #[PermissionDefinition('project', 'Weekly edit for poa', 'Allows authorized users to weekly edit for poa.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectPoaWeeklyEdit = 'project.poa.weekly.edit';
    #[PermissionDefinition('project', 'Weekly index for poa', 'Allows authorized users to weekly index for poa.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectPoaWeeklyIndex = 'project.poa.weekly.index';
    #[PermissionDefinition('project', 'Weekly store for poa', 'Allows authorized users to weekly store for poa.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectPoaWeeklyStore = 'project.poa.weekly.store';
    #[PermissionDefinition('project', 'Weekly update for poa', 'Allows authorized users to weekly update for poa.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectPoaWeeklyUpdate = 'project.poa.weekly.update';
    #[PermissionDefinition('project', 'Weekly view for poa', 'Allows authorized users to weekly view for poa.', ['admin', 'general-manager', 'manager', 'sub-manager'])]
    case ProjectPoaWeeklyView = 'project.poa.weekly.view';
    #[PermissionDefinition('project', 'Project report approve for project', 'Allows authorized users to project report approve for project.', ['admin', 'manager'])]
    case ProjectApproveReport = 'project.project.approve_report';
    #[PermissionDefinition('project', 'Calculate project expenses for project', 'Allows authorized users to calculate project expenses for project.', ['admin', 'manager'])]
    case ProjectCalculateExpenses = 'project.project.calculate_expenses';
    #[PermissionDefinition('project', 'Read creation options for project', 'Allows authorized users to read creation options for project.', ['admin', 'manager'])]
    case ProjectProjectCreate = 'project.project.create';
    #[PermissionDefinition('project', 'Create report for project', 'Allows authorized users to create report for project.', ['admin', 'manager'])]
    case ProjectCreateReport = 'project.project.create_report';
    #[PermissionDefinition('project', 'Delete report for project', 'Allows authorized users to delete report for project.', ['admin', 'manager'])]
    case ProjectDeleteReport = 'project.project.delete_report';
    #[PermissionDefinition('project', 'Delete project', 'Allows authorized users to delete project.', ['admin', 'manager'])]
    case ProjectDestroy = 'project.project.destroy';
    #[PermissionDefinition('project', 'Download report for project', 'Allows authorized users to download report for project.', ['admin', 'manager'])]
    case ProjectDownloadReport = 'project.project.download_report';
    #[PermissionDefinition('project', 'Read edit details for project', 'Allows authorized users to read edit details for project.', ['admin', 'manager'])]
    case ProjectEdit = 'project.project.edit';
    #[PermissionDefinition('project', 'Edit report for project', 'Allows authorized users to edit report for project.', ['admin', 'manager'])]
    case ProjectEditReport = 'project.project.edit_report';
    #[PermissionDefinition('project', 'Project expense for project expense', 'Allows authorized users to project expense for project expense.', ['admin', 'manager'])]
    case ProjectExpense = 'project.project.expense';
    #[PermissionDefinition('project', 'Fetch leaves for project', 'Allows authorized users to fetch leaves for project.', ['admin', 'manager'])]
    case ProjectFetchLeaves = 'project.project.fetch_leaves';
    #[PermissionDefinition('project', 'Fetch tasks for project', 'Allows authorized users to fetch tasks for project.', ['admin', 'manager'])]
    case ProjectFetchTasks = 'project.project.fetch_tasks';
    #[PermissionDefinition('project', 'Filter projects for project', 'Allows authorized users to filter projects for project.', ['admin', 'manager'])]
    case ProjectFilterProjects = 'project.project.filter_projects';
    #[PermissionDefinition('project', 'Generate report for project', 'Allows authorized users to generate report for project.', ['admin', 'manager'])]
    case ProjectGenerateReport = 'project.project.generate_report';
    #[PermissionDefinition('project', 'List project', 'Allows authorized users to list project.', ['admin', 'manager'])]
    case ProjectIndex = 'project.project.index';
    #[PermissionDefinition('project', 'Mark complete for project', 'Allows authorized users to mark complete for project.', ['admin', 'manager'])]
    case ProjectMarkComplete = 'project.project.mark_complete';
    #[PermissionDefinition('project', 'Member timelogs for project', 'Allows authorized users to member timelogs for project.', ['admin', 'manager'])]
    case ProjectMemberTimelogs = 'project.project.member_timelogs';
    #[PermissionDefinition('project', 'Milestone for project', 'Allows authorized users to milestone for project.', ['admin', 'manager'])]
    case ProjectMilestone = 'project.project.milestone';
    #[PermissionDefinition('project', 'Project milestones for project', 'Allows authorized users to project milestones for project.', ['admin', 'manager'])]
    case ProjectMilestones = 'project.project.milestones';
    #[PermissionDefinition('project', 'Report for project', 'Allows authorized users to report for project.', ['admin', 'manager'])]
    case ProjectReport = 'project.project.report';
    #[PermissionDefinition('project', 'Reports for project', 'Allows authorized users to reports for project.', ['admin', 'manager'])]
    case ProjectReports = 'project.project.reports';
    #[PermissionDefinition('project', 'View project', 'Allows authorized users to view project.', ['admin', 'manager'])]
    case ProjectShow = 'project.project.show';
    #[PermissionDefinition('project', 'Create project', 'Allows authorized users to create project.', ['admin', 'manager'])]
    case ProjectStore = 'project.project.store';
    #[PermissionDefinition('project', 'Store expense for project', 'Allows authorized users to store expense for project.', ['admin', 'manager'])]
    case ProjectStoreExpense = 'project.project.store_expense';
    #[PermissionDefinition('project', 'Task timelogs for project', 'Allows authorized users to task timelogs for project.', ['admin', 'manager'])]
    case ProjectTaskTimelogs = 'project.project.task_timelogs';
    #[PermissionDefinition('project', 'Tasks for project', 'Allows authorized users to tasks for project.', ['admin', 'manager'])]
    case ProjectTasks = 'project.project.tasks';
    #[PermissionDefinition('project', 'Timelog for project', 'Allows authorized users to timelog for project.', ['admin', 'manager'])]
    case ProjectProjectTimelog = 'project.project.timelog';
    #[PermissionDefinition('project', 'Timelog toggle for project', 'Allows authorized users to timelog toggle for project.', ['admin', 'manager'])]
    case ProjectTimelogToggle = 'project.project.timelog_toggle';
    #[PermissionDefinition('project', 'Toggle status for project', 'Allows authorized users to toggle status for project.', ['admin', 'manager'])]
    case ProjectToggleStatus = 'project.project.toggle_status';
    #[PermissionDefinition('project', 'Update project', 'Allows authorized users to update project.', ['admin', 'manager'])]
    case ProjectProjectUpdate = 'project.project.update';
    #[PermissionDefinition('project', 'Update report for project', 'Allows authorized users to update report for project.', ['admin', 'manager'])]
    case ProjectUpdateReport = 'project.project.update_report';
    #[PermissionDefinition('project', 'View project', 'Allows authorized users to view project.', ['admin', 'manager'])]
    case ProjectView = 'project.project.view';
    #[PermissionDefinition('project', 'Create projectExpense', 'Allows GET /api/v1/project/expense/create.', ['admin', 'general-manager', 'founder-assistant', 'hr'])]
    case ProjectProjectExpenseCreate = 'project.project_expense.create';
    #[PermissionDefinition('project', 'Delete projectExpense', 'Allows DELETE /api/v1/project/expense/{id}/delete.', ['admin', 'general-manager', 'founder-assistant', 'hr'])]
    case ProjectProjectExpenseDelete = 'project.project_expense.delete';
    #[PermissionDefinition('project', 'Edit projectExpense', 'Allows GET /api/v1/project/expense/{id}/edit.', ['admin', 'general-manager', 'founder-assistant', 'hr'])]
    case ProjectProjectExpenseEdit = 'project.project_expense.edit';
    #[PermissionDefinition('project', 'List project expense', 'Allows authorized users to list project expense.', ['admin'])]
    case ProjectProjectExpenseIndex = 'project.project_expense.index';
    #[PermissionDefinition('project', 'Update projectExpense', 'Allows PATCH /api/v1/project/expense/{id}.', ['admin', 'general-manager', 'founder-assistant', 'hr'])]
    case ProjectProjectExpenseUpdate = 'project.project_expense.update';
    #[PermissionDefinition('project', 'Change status for project expense', 'Allows authorized users to change status for project expense.', ['admin'])]
    case ProjectProjectExpenseUpdateStatus = 'project.project_expense.update_status';
    #[PermissionDefinition('project', 'Authorise for task', 'Allows authorized users to authorise for task.', ['admin', 'manager'])]
    case ProjectTaskAuthorise = 'project.task.authorise';
    #[PermissionDefinition('project', 'Duplicate for task', 'Allows authorized users to duplicate for task.', ['admin', 'manager'])]
    case ProjectTaskDuplicate = 'project.task.duplicate';
    #[PermissionDefinition('project', 'Employee mark complete for task', 'Allows authorized users to employee mark complete for task.', ['admin', 'employee', 'intern', 'manager'])]
    case ProjectTaskEmployeeMarkComplete = 'project.task.employee_mark_complete';
    #[PermissionDefinition('project', 'Employee mark in progress for task', 'Allows authorized users to employee mark in progress for task.', ['admin', 'employee', 'intern', 'manager'])]
    case ProjectTaskEmployeeMarkInProgress = 'project.task.employee_mark_in_progress';
    #[PermissionDefinition('project', 'Fetch employees for task', 'Allows authorized users to fetch employees for task.', ['admin', 'manager'])]
    case ProjectTaskFetchEmployee = 'project.task.fetch_employee';
    #[PermissionDefinition('project', 'Fetch milestone for task', 'Allows authorized users to fetch milestone for task.', ['admin', 'manager'])]
    case ProjectTaskFetchMilestone = 'project.task.fetch_milestone';
    #[PermissionDefinition('project', 'List task', 'Allows authorized users to list task.', ['admin', 'employee', 'intern'])]
    case ProjectTaskIndex = 'project.task.index';
    #[PermissionDefinition('project', 'Mark complete for task', 'Allows authorized users to mark complete for task.', ['admin', 'manager'])]
    case ProjectTaskMarkComplete = 'project.task.mark_complete';
    #[PermissionDefinition('project', 'Mis report export for task', 'Allows authorized users to mis report export for task.', ['admin', 'manager'])]
    case ProjectTaskMisExport = 'project.task.mis_export';
    #[PermissionDefinition('project', 'Mis report for task', 'Allows authorized users to mis report for task.', ['admin', 'manager'])]
    case ProjectTaskMisReport = 'project.task.mis_report';
    #[PermissionDefinition('project', 'Mis report filter for task', 'Allows authorized users to mis report filter for task.', ['admin', 'manager'])]
    case ProjectTaskMisReportFilter = 'project.task.mis_report_filter';
    #[PermissionDefinition('project', 'Reopen for task', 'Allows authorized users to reopen for task.', ['admin', 'manager'])]
    case ProjectTaskReopen = 'project.task.reopen';
    #[PermissionDefinition('project', 'Sub tasks view for task', 'Allows authorized users to sub tasks view for task.', ['admin', 'manager'])]
    case ProjectTaskSubTasksView = 'project.task.sub_tasks_view';
    #[PermissionDefinition('project', 'View task', 'Allows authorized users to view task.', ['admin', 'employee', 'intern'])]
    case ProjectTaskView = 'project.task.view';
    #[PermissionDefinition('project', 'Project timelog approve with task', 'Allows the project timelog approve with task operation within projects.', ['admin'])]
    case ProjectTimelogApproveWithTask = 'project.timelog_approve_with_task';
    #[PermissionDefinition('project', 'Project analytics read', 'Allows the project analytics read operation within projects.', ['admin'])]
    case ProjectAnalyticsRead = 'project_analytics_read';
    #[PermissionDefinition('project', 'Project create', 'Allows the project create operation within projects.', ['admin'])]
    case ProjectCreate = 'project_create';
    #[PermissionDefinition('project', 'Project delete', 'Allows the project delete operation within projects.', ['admin'])]
    case ProjectDelete = 'project_delete';
    #[PermissionDefinition('project', 'Project expense read', 'Allows the project expense read operation within projects.', ['accounts', 'admin', 'manager'])]
    case ProjectExpenseRead = 'project_expense_read';
    #[PermissionDefinition('project', 'Project milestone read', 'Allows the project milestone read operation within projects.', ['admin', 'manager'])]
    case ProjectMilestoneRead = 'project_milestone_read';
    #[PermissionDefinition('project', 'Project read', 'Allows the project read operation within projects.', ['admin', 'manager'])]
    case ProjectRead = 'project_read';
    #[PermissionDefinition('project', 'Project report approve', 'Allows the project report approve operation within projects.', ['admin', 'manager'])]
    case ProjectReportApprove = 'project_report_approve';
    #[PermissionDefinition('project', 'Project report delete', 'Allows the project report delete operation within projects.', ['admin', 'manager'])]
    case ProjectReportDelete = 'project_report_delete';
    #[PermissionDefinition('project', 'Project report download', 'Allows the project report download operation within projects.', ['admin', 'manager'])]
    case ProjectReportDownload = 'project_report_download';
    #[PermissionDefinition('project', 'Project report read', 'Allows the project report read operation within projects.', ['admin', 'manager'])]
    case ProjectReportRead = 'project_report_read';
    #[PermissionDefinition('project', 'Project report update', 'Allows the project report update operation within projects.', ['admin', 'manager'])]
    case ProjectReportUpdate = 'project_report_update';
    #[PermissionDefinition('project', 'Project task', 'Allows the project task operation within projects.', ['admin', 'manager'])]
    case ProjectTask = 'project_task';
    #[PermissionDefinition('project', 'Project timelog', 'Allows the project timelog operation within projects.', ['admin', 'manager'])]
    case ProjectTimelog = 'project_timelog';
    #[PermissionDefinition('project', 'Project update', 'Allows the project update operation within projects.', ['admin', 'manager'])]
    case ProjectUpdate = 'project_update';
    #[PermissionDefinition('project', 'Task create', 'Allows the task create operation within projects.', ['admin', 'manager'])]
    case TaskCreate = 'task_create';
    #[PermissionDefinition('project', 'Task delete', 'Allows the task delete operation within projects.', ['admin'])]
    case TaskDelete = 'task_delete';
    #[PermissionDefinition('project', 'Task own read', 'Allows the task own read operation within projects.', ['admin', 'employee', 'intern', 'manager'])]
    case TaskOwnRead = 'task_own_read';
    #[PermissionDefinition('project', 'Task read', 'Allows the task read operation within projects.', ['admin', 'manager'])]
    case TaskRead = 'task_read';
    #[PermissionDefinition('project', 'Task update', 'Allows the task update operation within projects.', ['admin', 'manager'])]
    case TaskUpdate = 'task_update';

    // Recruitment
    #[PermissionDefinition('recruitment', 'Interpersonal skill create', 'Allows the interpersonal skill create operation within recruitment.', ['admin', 'hr'])]
    case InterpersonalSkillCreate = 'interpersonal_skill_create';
    #[PermissionDefinition('recruitment', 'Interpersonal skill read', 'Allows the interpersonal skill read operation within recruitment.', ['admin', 'hr'])]
    case InterpersonalSkillRead = 'interpersonal_skill_read';
    #[PermissionDefinition('recruitment', 'Interpersonal skill update', 'Allows the interpersonal skill update operation within recruitment.', ['admin', 'hr'])]
    case InterpersonalSkillUpdate = 'interpersonal_skill_update';
    #[PermissionDefinition('recruitment', 'Interview create', 'Allows the interview create operation within recruitment.', ['admin', 'hr'])]
    case InterviewCreate = 'interview_create';
    #[PermissionDefinition('recruitment', 'Interview read', 'Allows the interview read operation within recruitment.', ['admin', 'employee'])]
    case InterviewRead = 'interview_read';
    #[PermissionDefinition('recruitment', 'Interview read all', 'Allows the interview read all operation within recruitment.', ['admin', 'hr'])]
    case InterviewReadAll = 'interview_read_all';
    #[PermissionDefinition('recruitment', 'Interview update', 'Allows the interview update operation within recruitment.', ['admin', 'employee', 'hr', 'manager'])]
    case InterviewUpdate = 'interview_update';
    #[PermissionDefinition('recruitment', 'Job approve position', 'Allows the job approve position operation within recruitment.', ['admin'])]
    case JobApprovePosition = 'job.approve_position';
    #[PermissionDefinition('recruitment', 'Job create', 'Allows the job create operation within recruitment.', ['admin', 'hr'])]
    case JobCreate = 'job.create';
    #[PermissionDefinition('recruitment', 'Job delete', 'Allows the job delete operation within recruitment.', ['admin', 'hr'])]
    case JobDelete = 'job.delete';
    #[PermissionDefinition('recruitment', 'Job read', 'Allows the job read operation within recruitment.', ['admin', 'hr'])]
    case JobRead = 'job.read';
    #[PermissionDefinition('recruitment', 'Job update', 'Allows the job update operation within recruitment.', ['admin', 'hr'])]
    case JobUpdate = 'job.update';
    #[PermissionDefinition('recruitment', 'Job view logs', 'Allows the job view logs operation within recruitment.', ['admin'])]
    case JobViewLogs = 'job.view_logs';
    #[PermissionDefinition('recruitment', 'Download recruitment attachment', 'Download a candidate resume or portfolio.', ['admin', 'hr', 'ta'])]
    case RecruitmentApplicationDownloadAttachment = 'recruitment.application.download_attachment';
    #[PermissionDefinition('recruitment', 'Create offer letter for responses', 'Allows authorized users to create offer letter for responses.', ['admin', 'hr'])]
    case RecruitmentCreateOfferLetter = 'recruitment.create_offer_letter';
    #[PermissionDefinition('recruitment', 'Read creation options for hr response', 'Allows authorized users to read creation options for hr response.', ['admin', 'hr'])]
    case RecruitmentHrResponsesCreate = 'recruitment.hr.responses.create';
    #[PermissionDefinition('recruitment', 'Read edit details for hr response', 'Allows authorized users to read edit details for hr response.', ['admin', 'hr'])]
    case RecruitmentHrResponsesEdit = 'recruitment.hr.responses.edit';
    #[PermissionDefinition('recruitment', 'Create hr response', 'Allows authorized users to create hr response.', ['admin', 'hr'])]
    case RecruitmentHrResponsesStore = 'recruitment.hr.responses.store';
    #[PermissionDefinition('recruitment', 'Update hr response', 'Allows authorized users to update hr response.', ['admin', 'hr'])]
    case RecruitmentHrResponsesUpdate = 'recruitment.hr.responses.update';
    #[PermissionDefinition('recruitment', 'Read creation options for interpersonal skill', 'Allows authorized users to read creation options for interpersonal skill.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case RecruitmentInterpersonalSkillCreate = 'recruitment.interpersonal_skill.create';
    #[PermissionDefinition('recruitment', 'Read edit details for interpersonal skill', 'Allows authorized users to read edit details for interpersonal skill.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case RecruitmentInterpersonalSkillEdit = 'recruitment.interpersonal_skill.edit';
    #[PermissionDefinition('recruitment', 'List interpersonal skill', 'Allows authorized users to list interpersonal skill.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case RecruitmentInterpersonalSkillIndex = 'recruitment.interpersonal_skill.index';
    #[PermissionDefinition('recruitment', 'Create interpersonal skill', 'Allows authorized users to create interpersonal skill.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case RecruitmentInterpersonalSkillStore = 'recruitment.interpersonal_skill.store';
    #[PermissionDefinition('recruitment', 'Toggle status for interpersonal skill', 'Allows authorized users to toggle status for interpersonal skill.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case RecruitmentInterpersonalSkillToggleStatus = 'recruitment.interpersonal_skill.toggle_status';
    #[PermissionDefinition('recruitment', 'Update interpersonal skill', 'Allows authorized users to update interpersonal skill.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case RecruitmentInterpersonalSkillUpdate = 'recruitment.interpersonal_skill.update';
    #[PermissionDefinition('recruitment', 'View details for scheduled interview', 'Allows authorized users to view details for scheduled interview.', ['admin', 'employee', 'manager'])]
    case RecruitmentInterviewViewDetails = 'recruitment.interview.view_details';
    #[PermissionDefinition('recruitment', 'Approve position for job', 'Allows authorized users to approve position for job.', ['admin', 'hr'])]
    case RecruitmentJobApprovePosition = 'recruitment.job.approve_position';
    #[PermissionDefinition('recruitment', 'Close vacancy for job', 'Allows authorized users to close vacancy for job.', ['admin', 'hr'])]
    case RecruitmentJobCloseVacancy = 'recruitment.job.close_vacancy';
    #[PermissionDefinition('recruitment', 'Read creation options for job', 'Allows authorized users to read creation options for job.', ['admin', 'hr'])]
    case RecruitmentJobCreate = 'recruitment.job.create';
    #[PermissionDefinition('recruitment', 'Department data for job', 'Allows authorized users to department data for job.', ['admin', 'hr'])]
    case RecruitmentJobDepartmentData = 'recruitment.job.department_data';
    #[PermissionDefinition('recruitment', 'Delete job', 'Allows authorized users to delete job.', ['admin', 'hr'])]
    case RecruitmentJobDestroy = 'recruitment.job.destroy';
    #[PermissionDefinition('recruitment', 'Read edit details for job', 'Allows authorized users to read edit details for job.', ['admin', 'hr'])]
    case RecruitmentJobEdit = 'recruitment.job.edit';
    #[PermissionDefinition('recruitment', 'List job', 'Allows authorized users to list job.', ['admin', 'hr'])]
    case RecruitmentJobIndex = 'recruitment.job.index';
    #[PermissionDefinition('recruitment', 'Open vacancy for job', 'Allows authorized users to open vacancy for job.', ['admin', 'hr'])]
    case RecruitmentJobOpenVacancy = 'recruitment.job.open_vacancy';
    #[PermissionDefinition('recruitment', 'View job', 'Allows authorized users to view job.', ['admin', 'hr'])]
    case RecruitmentJobShow = 'recruitment.job.show';
    #[PermissionDefinition('recruitment', 'Create job', 'Allows authorized users to create job.', ['admin', 'hr'])]
    case RecruitmentJobStore = 'recruitment.job.store';
    #[PermissionDefinition('recruitment', 'Toggle status for job', 'Allows authorized users to toggle status for job.', ['admin', 'hr'])]
    case RecruitmentJobToggleStatus = 'recruitment.job.toggle_status';
    #[PermissionDefinition('recruitment', 'Update job', 'Allows authorized users to update job.', ['admin', 'hr'])]
    case RecruitmentJobUpdate = 'recruitment.job.update';
    #[PermissionDefinition('recruitment', 'Vacancies for job', 'Allows authorized users to vacancies for job.', ['admin', 'hr'])]
    case RecruitmentJobVacancies = 'recruitment.job.vacancies';
    #[PermissionDefinition('recruitment', 'Vacancy destroy for job', 'Allows authorized users to vacancy destroy for job.', ['admin', 'hr'])]
    case RecruitmentJobVacancyDestroy = 'recruitment.job.vacancy_destroy';
    #[PermissionDefinition('recruitment', 'Vacancy edit for job', 'Allows authorized users to vacancy edit for job.', ['admin', 'hr'])]
    case RecruitmentJobVacancyEdit = 'recruitment.job.vacancy_edit';
    #[PermissionDefinition('recruitment', 'Vacancy update for job', 'Allows authorized users to vacancy update for job.', ['admin', 'hr'])]
    case RecruitmentJobVacancyUpdate = 'recruitment.job.vacancy_update';
    #[PermissionDefinition('recruitment', 'View logs for job', 'Allows authorized users to view logs for job.', ['admin', 'hr'])]
    case RecruitmentJobViewLogs = 'recruitment.job.view_logs';
    #[PermissionDefinition('recruitment', 'Read creation options for referral', 'Allows authorized users to read creation options for referral.', ['admin', 'employee', 'hr', 'intern'])]
    case RecruitmentReferralCreate = 'recruitment.referral.create';
    #[PermissionDefinition('recruitment', 'Delete referral', 'Allows authorized users to delete referral.', ['admin', 'employee', 'hr', 'intern'])]
    case RecruitmentReferralDelete = 'recruitment.referral.delete';
    #[PermissionDefinition('recruitment', 'Read edit details for referral', 'Allows authorized users to read edit details for referral.', ['admin', 'employee', 'hr', 'intern'])]
    case RecruitmentReferralEdit = 'recruitment.referral.edit';
    #[PermissionDefinition('recruitment', 'List referral', 'Allows authorized users to list referral.', ['admin', 'employee', 'hr', 'intern'])]
    case RecruitmentReferralIndex = 'recruitment.referral.index';
    #[PermissionDefinition('recruitment', 'Mark paid for referral', 'Allows authorized users to mark paid for referral.', ['admin', 'employee', 'hr', 'intern'])]
    case RecruitmentReferralMarkPaid = 'recruitment.referral.mark_paid';
    #[PermissionDefinition('recruitment', 'View resume for referral', 'Allows authorized users to view resume for referral.', ['admin', 'employee', 'hr', 'intern'])]
    case RecruitmentReferralResumeView = 'recruitment.referral.resume.view';
    #[PermissionDefinition('recruitment', 'Create referral', 'Allows authorized users to create referral.', ['admin', 'employee', 'hr', 'intern'])]
    case RecruitmentReferralStore = 'recruitment.referral.store';
    #[PermissionDefinition('recruitment', 'Update referral', 'Allows authorized users to update referral.', ['admin', 'employee', 'hr', 'intern'])]
    case RecruitmentReferralUpdate = 'recruitment.referral.update';
    #[PermissionDefinition('recruitment', 'Read creation options for responses', 'Allows authorized users to read creation options for responses.', ['admin', 'hr'])]
    case RecruitmentResponsesCreateResponse = 'recruitment.responses.create_response';
    #[PermissionDefinition('recruitment', 'Read edit details for responses', 'Allows authorized users to read edit details for responses.', ['admin', 'hr'])]
    case RecruitmentResponsesEditResponse = 'recruitment.responses.edit_response';
    #[PermissionDefinition('recruitment', 'Filter for responses', 'Allows authorized users to filter for responses.', ['admin', 'hr'])]
    case RecruitmentResponsesFilter = 'recruitment.responses.filter';
    #[PermissionDefinition('recruitment', 'Get responses for responses', 'Allows authorized users to get responses for responses.', ['admin', 'hr'])]
    case RecruitmentResponsesGetResponses = 'recruitment.responses.get_responses';
    #[PermissionDefinition('recruitment', 'List responses', 'Allows authorized users to list responses.', ['admin', 'hr'])]
    case RecruitmentResponsesIndex = 'recruitment.responses.index';
    #[PermissionDefinition('recruitment', 'Create responses', 'Allows authorized users to create responses.', ['admin', 'hr'])]
    case RecruitmentResponsesStoreResponse = 'recruitment.responses.store_response';
    #[PermissionDefinition('recruitment', 'Update responses', 'Allows authorized users to update responses.', ['admin', 'hr'])]
    case RecruitmentResponsesUpdateResponse = 'recruitment.responses.update_response';
    #[PermissionDefinition('recruitment', 'Vacancy response for responses', 'Allows authorized users to vacancy response for responses.', ['admin', 'hr'])]
    case RecruitmentResponsesVacancyResponse = 'recruitment.responses.vacancy_response';
    #[PermissionDefinition('recruitment', 'View responses', 'Allows authorized users to view responses.', ['admin', 'hr'])]
    case RecruitmentResponsesViewResponse = 'recruitment.responses.view_response';
    #[PermissionDefinition('recruitment', 'Filter for scheduled interview', 'Allows authorized users to filter for scheduled interview.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case RecruitmentScheduleFilter = 'recruitment.schedule.filter';
    #[PermissionDefinition('recruitment', 'List scheduled interview', 'Allows authorized users to list scheduled interview.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case RecruitmentScheduleIndex = 'recruitment.schedule.index';
    #[PermissionDefinition('recruitment', 'Read edit details for scheduled interview', 'Allows authorized users to read edit details for scheduled interview.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case RecruitmentScheduleInterviewEdit = 'recruitment.schedule.interview.edit';
    #[PermissionDefinition('recruitment', 'Create scheduled interview', 'Allows authorized users to create scheduled interview.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case RecruitmentScheduleInterviewStore = 'recruitment.schedule.interview.store';
    #[PermissionDefinition('recruitment', 'Toggle status for scheduled interview', 'Allows authorized users to toggle status for scheduled interview.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case RecruitmentScheduleInterviewToggleStatus = 'recruitment.schedule.interview.toggle_status';
    #[PermissionDefinition('recruitment', 'Update scheduled interview', 'Allows authorized users to update scheduled interview.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case RecruitmentScheduleInterviewUpdate = 'recruitment.schedule.interview.update';
    #[PermissionDefinition('recruitment', 'Interviews for scheduled interview', 'Allows authorized users to interviews for scheduled interview.', ['admin', 'employee', 'manager'])]
    case RecruitmentScheduleInterviews = 'recruitment.schedule.interviews';
    #[PermissionDefinition('recruitment', 'Send mail to applicant for scheduled interview', 'Allows authorized users to send mail to applicant for scheduled interview.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case RecruitmentSendMailToApplicant = 'recruitment.send_mail.to_applicant';
    #[PermissionDefinition('recruitment', 'Read creation options for skill', 'Allows authorized users to read creation options for skill.', ['admin', 'hr'])]
    case RecruitmentSkillCreate = 'recruitment.skill.create';
    #[PermissionDefinition('recruitment', 'Delete skill', 'Allows authorized users to delete skill.', ['admin', 'hr'])]
    case RecruitmentSkillDelete = 'recruitment.skill.delete';
    #[PermissionDefinition('recruitment', 'Read edit details for skill', 'Allows authorized users to read edit details for skill.', ['admin', 'hr'])]
    case RecruitmentSkillEdit = 'recruitment.skill.edit';
    #[PermissionDefinition('recruitment', 'List skill', 'Allows authorized users to list skill.', ['admin', 'hr'])]
    case RecruitmentSkillIndex = 'recruitment.skill.index';
    #[PermissionDefinition('recruitment', 'Mark complete for skill response', 'Allows authorized users to mark complete for skill response.', ['admin', 'employee', 'hr', 'manager'])]
    case RecruitmentSkillMarkComplete = 'recruitment.skill.mark_complete';
    #[PermissionDefinition('recruitment', 'Read edit details for skill response', 'Allows authorized users to read edit details for skill response.', ['admin', 'hr'])]
    case RecruitmentSkillResponsesEdit = 'recruitment.skill.responses.edit';
    #[PermissionDefinition('recruitment', 'Create skill response', 'Allows authorized users to create skill response.', ['admin', 'employee', 'hr', 'manager'])]
    case RecruitmentSkillResponsesStore = 'recruitment.skill.responses.store';
    #[PermissionDefinition('recruitment', 'Update skill response', 'Allows authorized users to update skill response.', ['admin', 'hr'])]
    case RecruitmentSkillResponsesUpdate = 'recruitment.skill.responses.update';
    #[PermissionDefinition('recruitment', 'Create skill', 'Allows authorized users to create skill.', ['admin', 'hr'])]
    case RecruitmentSkillStore = 'recruitment.skill.store';
    #[PermissionDefinition('recruitment', 'Toggle status for skill', 'Allows authorized users to toggle status for skill.', ['admin', 'hr'])]
    case RecruitmentSkillToggleStatus = 'recruitment.skill.toggle_status';
    #[PermissionDefinition('recruitment', 'Update skill', 'Allows authorized users to update skill.', ['admin', 'hr'])]
    case RecruitmentSkillUpdate = 'recruitment.skill.update';
    #[PermissionDefinition('recruitment', 'Verify skill for skill', 'Allows authorized users to verify skill for skill.', ['admin', 'hr'])]
    case RecruitmentSkillVerify = 'recruitment.skill.verify';
    #[PermissionDefinition('recruitment', 'View skill', 'Allows GET /api/v1/skill/{id}.', ['admin', 'hr', 'ta', 'general-manager'])]
    case RecruitmentSkillView = 'recruitment.skill.view';
    #[PermissionDefinition('recruitment', 'Read creation options for staff augmentation', 'Allows authorized users to read creation options for staff augmentation.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case RecruitmentStaffCreate = 'recruitment.staff.create';
    #[PermissionDefinition('recruitment', 'Read edit details for staff augmentation', 'Allows authorized users to read edit details for staff augmentation.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case RecruitmentStaffEdit = 'recruitment.staff.edit';
    #[PermissionDefinition('recruitment', 'List staff augmentation', 'Allows authorized users to list staff augmentation.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case RecruitmentStaffIndex = 'recruitment.staff.index';
    #[PermissionDefinition('recruitment', 'Print for staff augmentation', 'Allows authorized users to print for staff augmentation.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case RecruitmentStaffPrint = 'recruitment.staff.print';
    #[PermissionDefinition('recruitment', 'View staff augmentation', 'Allows authorized users to view staff augmentation.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case RecruitmentStaffShow = 'recruitment.staff.show';
    #[PermissionDefinition('recruitment', 'Create staff augmentation', 'Allows authorized users to create staff augmentation.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case RecruitmentStaffStore = 'recruitment.staff.store';
    #[PermissionDefinition('recruitment', 'Update staff augmentation', 'Allows authorized users to update staff augmentation.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case RecruitmentStaffUpdate = 'recruitment.staff.update';
    #[PermissionDefinition('recruitment', 'Toggle critical status for job', 'Allows authorized users to toggle critical status for job.', ['admin', 'hr'])]
    case RecruitmentVacancyToggleCriticality = 'recruitment.vacancy.toggle_criticality';
    #[PermissionDefinition('recruitment', 'Referral create', 'Allows the referral create operation within recruitment.', ['admin', 'employee', 'hr', 'intern'])]
    case ReferralCreate = 'referral_create';
    #[PermissionDefinition('recruitment', 'Referral delete', 'Allows the referral delete operation within recruitment.', ['admin', 'employee', 'intern'])]
    case ReferralDelete = 'referral_delete';
    #[PermissionDefinition('recruitment', 'Referral paid', 'Allows the referral paid operation within recruitment.', ['admin', 'employee', 'hr', 'intern'])]
    case ReferralPaid = 'referral_paid';
    #[PermissionDefinition('recruitment', 'Referral read', 'Allows the referral read operation within recruitment.', ['admin', 'employee', 'hr', 'intern'])]
    case ReferralRead = 'referral_read';
    #[PermissionDefinition('recruitment', 'Referral read all', 'Allows the referral read all operation within recruitment.', ['admin', 'hr'])]
    case ReferralReadAll = 'referral_read_all';
    #[PermissionDefinition('recruitment', 'Referral update', 'Allows the referral update operation within recruitment.', ['admin', 'employee', 'hr', 'intern'])]
    case ReferralUpdate = 'referral_update';
    #[PermissionDefinition('recruitment', 'Response create', 'Allows the response create operation within recruitment.', ['admin', 'hr'])]
    case ResponseCreate = 'response_create';
    #[PermissionDefinition('recruitment', 'Response hr interview', 'Allows the response hr interview operation within recruitment.', ['admin', 'hr'])]
    case ResponseHrInterview = 'response_hr_interview';
    #[PermissionDefinition('recruitment', 'Response read', 'Allows the response read operation within recruitment.', ['admin', 'hr'])]
    case ResponseRead = 'response_read';
    #[PermissionDefinition('recruitment', 'Response skill interview', 'Allows the response skill interview operation within recruitment.', ['admin', 'employee', 'hr', 'manager'])]
    case ResponseSkillInterview = 'response_skill_interview';
    #[PermissionDefinition('recruitment', 'Response update', 'Allows the response update operation within recruitment.', ['admin', 'hr'])]
    case ResponseUpdate = 'response_update';
    #[PermissionDefinition('recruitment', 'Skill create', 'Allows the skill create operation within recruitment.', ['admin'])]
    case SkillCreate = 'skill.create';
    #[PermissionDefinition('recruitment', 'Skill delete', 'Allows the skill delete operation within recruitment.', ['admin'])]
    case SkillDelete = 'skill.delete';
    #[PermissionDefinition('recruitment', 'Skill read', 'Allows the skill read operation within recruitment.', ['admin', 'hr'])]
    case SkillRead = 'skill.read';
    #[PermissionDefinition('recruitment', 'Skill update', 'Allows the skill update operation within recruitment.', ['admin'])]
    case SkillUpdate = 'skill.update';
    #[PermissionDefinition('recruitment', 'Staff create', 'Allows the staff create operation within recruitment.', ['admin'])]
    case StaffCreate = 'staff_create';
    #[PermissionDefinition('recruitment', 'Staff read', 'Allows the staff read operation within recruitment.', ['admin'])]
    case StaffRead = 'staff_read';
    #[PermissionDefinition('recruitment', 'Staff update', 'Allows the staff update operation within recruitment.', ['admin'])]
    case StaffUpdate = 'staff_update';
    #[PermissionDefinition('recruitment', 'Vacancy delete', 'Allows the vacancy delete operation within recruitment.', ['admin'])]
    case VacancyDelete = 'vacancy.delete';

    // HR
    #[PermissionDefinition('hr', 'Assigned badge create', 'Allows the assigned badge create operation within hr.', ['admin', 'hr'])]
    case AssignedBadgeCreate = 'assigned_badge_create';
    #[PermissionDefinition('hr', 'Assigned badge delete', 'Allows the assigned badge delete operation within hr.', ['admin', 'hr'])]
    case AssignedBadgeDelete = 'assigned_badge_delete';
    #[PermissionDefinition('hr', 'Assigned badge read', 'Allows the assigned badge read operation within hr.', ['admin', 'hr'])]
    case AssignedBadgeRead = 'assigned_badge_read';
    #[PermissionDefinition('hr', 'Assigned badge update', 'Allows the assigned badge update operation within hr.', ['admin', 'hr'])]
    case AssignedBadgeUpdate = 'assigned_badge_update';
    #[PermissionDefinition('hr', 'Badge create', 'Allows the badge create operation within hr.', ['admin', 'hr'])]
    case BadgeCreate = 'badge_create';
    #[PermissionDefinition('hr', 'Badge read', 'Allows the badge read operation within hr.', ['admin', 'hr'])]
    case BadgeRead = 'badge_read';
    #[PermissionDefinition('hr', 'Badge update', 'Allows the badge update operation within hr.', ['admin', 'hr'])]
    case BadgeUpdate = 'badge_update';
    #[PermissionDefinition('hr', 'Department create', 'Allows the department create operation within hr.', ['admin'])]
    case DepartmentCreate = 'department_create';
    #[PermissionDefinition('hr', 'Department read', 'Allows the department read operation within hr.', ['admin', 'hr'])]
    case DepartmentRead = 'department_read';
    #[PermissionDefinition('hr', 'Department update', 'Allows the department update operation within hr.', ['admin'])]
    case DepartmentUpdate = 'department_update';
    #[PermissionDefinition('hr', 'Designation create', 'Allows the designation create operation within hr.', ['admin'])]
    case DesignationCreate = 'designation.create';
    #[PermissionDefinition('hr', 'Designation read', 'Allows the designation read operation within hr.', ['admin', 'hr'])]
    case DesignationRead = 'designation.read';
    #[PermissionDefinition('hr', 'Designation update', 'Allows the designation update operation within hr.', ['admin'])]
    case DesignationUpdate = 'designation.update';
    #[PermissionDefinition('hr', 'Flag create', 'Allows the flag create operation within hr.', ['admin', 'hr'])]
    case FlagCreate = 'flag_create';
    #[PermissionDefinition('hr', 'Flag delete', 'Allows the flag delete operation within hr.', ['admin', 'hr'])]
    case FlagDelete = 'flag_delete';
    #[PermissionDefinition('hr', 'Flag log', 'Allows the flag log operation within hr.', ['admin'])]
    case FlagLog = 'flag_log';
    #[PermissionDefinition('hr', 'Flag read', 'Allows the flag read operation within hr.', ['admin', 'hr'])]
    case FlagRead = 'flag_read';
    #[PermissionDefinition('hr', 'Flag update', 'Allows the flag update operation within hr.', ['admin', 'hr'])]
    case FlagUpdate = 'flag_update';
    #[PermissionDefinition('hr', 'Flag view', 'Allows the flag view operation within hr.', ['admin', 'employee', 'intern'])]
    case FlagView = 'flag_view';
    #[PermissionDefinition('hr', 'Approve for knowledge base', 'Allows authorized users to approve for knowledge base.', ['admin'])]
    case HrAdminKnowledgeBaseApprove = 'hr.admin.knowledge_base.approve';
    #[PermissionDefinition('hr', 'Read creation options for knowledge base', 'Allows authorized users to read creation options for knowledge base.', ['admin'])]
    case HrAdminKnowledgeBaseCreate = 'hr.admin.knowledge_base.create';
    #[PermissionDefinition('hr', 'Read edit details for knowledge base', 'Allows authorized users to read edit details for knowledge base.', ['admin'])]
    case HrAdminKnowledgeBaseEdit = 'hr.admin.knowledge_base.edit';
    #[PermissionDefinition('hr', 'Fetch category for knowledge base', 'Allows authorized users to fetch category for knowledge base.', ['admin'])]
    case HrAdminKnowledgeBaseFetchCategory = 'hr.admin.knowledge_base.fetch_category';
    #[PermissionDefinition('hr', 'List knowledge base', 'Allows authorized users to list knowledge base.', ['admin'])]
    case HrAdminKnowledgeBaseIndex = 'hr.admin.knowledge_base.index';
    #[PermissionDefinition('hr', 'Mark star for knowledge base', 'Allows authorized users to mark star for knowledge base.', ['admin'])]
    case HrAdminKnowledgeBaseMarkStar = 'hr.admin.knowledge_base.mark_star';
    #[PermissionDefinition('hr', 'Reject for knowledge base', 'Allows authorized users to reject for knowledge base.', ['admin'])]
    case HrAdminKnowledgeBaseReject = 'hr.admin.knowledge_base.reject';
    #[PermissionDefinition('hr', 'Create knowledge base', 'Allows authorized users to create knowledge base.', ['admin'])]
    case HrAdminKnowledgeBaseStore = 'hr.admin.knowledge_base.store';
    #[PermissionDefinition('hr', 'Update knowledge base', 'Allows authorized users to update knowledge base.', ['admin'])]
    case HrAdminKnowledgeBaseUpdate = 'hr.admin.knowledge_base.update';
    #[PermissionDefinition('hr', 'Read creation options for setting', 'Allows authorized users to read creation options for setting.', ['admin'])]
    case HrAdminSettingCreate = 'hr.admin.setting.create';
    #[PermissionDefinition('hr', 'Read edit details for setting', 'Allows authorized users to read edit details for setting.', ['admin'])]
    case HrAdminSettingEdit = 'hr.admin.setting.edit';
    #[PermissionDefinition('hr', 'List setting', 'Allows authorized users to list setting.', ['admin'])]
    case HrAdminSettingIndex = 'hr.admin.setting.index';
    #[PermissionDefinition('hr', 'Create setting', 'Allows authorized users to create setting.', ['admin'])]
    case HrAdminSettingStore = 'hr.admin.setting.store';
    #[PermissionDefinition('hr', 'Update setting', 'Allows authorized users to update setting.', ['admin'])]
    case HrAdminSettingUpdate = 'hr.admin.setting.update';
    #[PermissionDefinition('hr', 'Read creation options for assign kpi', 'Allows authorized users to read creation options for assign kpi.', ['admin'])]
    case HrAssignKpiCreate = 'hr.assign_kpi.create';
    #[PermissionDefinition('hr', 'Delete assign kpi', 'Allows authorized users to delete assign kpi.', ['admin'])]
    case HrAssignKpiDelete = 'hr.assign_kpi.delete';
    #[PermissionDefinition('hr', 'Read edit details for assign kpi', 'Allows authorized users to read edit details for assign kpi.', ['admin'])]
    case HrAssignKpiEdit = 'hr.assign_kpi.edit';
    #[PermissionDefinition('hr', 'Fetchemployees assignKpi', 'Allows POST /api/v1/assign/kpi/fetchEmployees.', ['admin', 'hr', 'general-manager'])]
    case HrAssignKpiFetchEmployees = 'hr.assign_kpi.fetch_employees';
    #[PermissionDefinition('hr', 'Fetch kpis for assign kpi', 'Allows authorized users to fetch kpis for assign kpi.', ['admin'])]
    case HrAssignKpiFetchKpis = 'hr.assign_kpi.fetch_kpis';
    #[PermissionDefinition('hr', 'Create assign kpi', 'Allows authorized users to create assign kpi.', ['admin'])]
    case HrAssignKpiStore = 'hr.assign_kpi.store';
    #[PermissionDefinition('hr', 'Update assign kpi', 'Allows authorized users to update assign kpi.', ['admin'])]
    case HrAssignKpiUpdate = 'hr.assign_kpi.update';
    #[PermissionDefinition('hr', 'Read creation options for assigned badge', 'Allows authorized users to read creation options for assigned badge.', ['admin', 'hr'])]
    case HrAssignedBadgeCreate = 'hr.assigned_badge.create';
    #[PermissionDefinition('hr', 'Delete assigned badge', 'Allows authorized users to delete assigned badge.', ['admin', 'hr'])]
    case HrAssignedBadgeDestroy = 'hr.assigned_badge.destroy';
    #[PermissionDefinition('hr', 'Read edit details for assigned badge', 'Allows authorized users to read edit details for assigned badge.', ['admin', 'hr'])]
    case HrAssignedBadgeEdit = 'hr.assigned_badge.edit';
    #[PermissionDefinition('hr', 'List assigned badge', 'Allows authorized users to list assigned badge.', ['admin', 'hr'])]
    case HrAssignedBadgeIndex = 'hr.assigned_badge.index';
    #[PermissionDefinition('hr', 'Revoke for assigned badge', 'Allows authorized users to revoke for assigned badge.', ['admin', 'hr'])]
    case HrAssignedBadgeRevoke = 'hr.assigned_badge.revoke';
    #[PermissionDefinition('hr', 'Create assigned badge', 'Allows authorized users to create assigned badge.', ['admin', 'hr'])]
    case HrAssignedBadgeStore = 'hr.assigned_badge.store';
    #[PermissionDefinition('hr', 'Update assigned badge', 'Allows authorized users to update assigned badge.', ['admin', 'hr'])]
    case HrAssignedBadgeUpdate = 'hr.assigned_badge.update';
    #[PermissionDefinition('hr', 'Assigned badges for dashboard', 'Allows authorized users to assigned badges for dashboard.', ['accounts', 'admin', 'employee', 'general-manager', 'hr', 'intern', 'manager', 'sales'])]
    case HrAssignedBadgeView = 'hr.assigned_badge.view';
    #[PermissionDefinition('hr', 'Assigned badges for dashboard', 'Allows authorized users to assigned badges for dashboard.', ['admin', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case HrAssignedBadgesShow = 'hr.assigned_badges.show';
    #[PermissionDefinition('hr', 'List assign kpi', 'Allows authorized users to list assign kpi.', ['admin'])]
    case HrAssignedKpiIndex = 'hr.assigned_kpi.index';
    #[PermissionDefinition('hr', 'View assign kpi', 'Allows authorized users to view assign kpi.', ['admin'])]
    case HrAssignedkpisView = 'hr.assignedkpis.view';
    #[PermissionDefinition('hr', 'View details for assign kpi', 'Allows authorized users to view details for assign kpi.', ['admin'])]
    case HrAssignedkpisViewDetails = 'hr.assignedkpis.view_details';
    #[PermissionDefinition('hr', 'Read creation options for badge', 'Allows authorized users to read creation options for badge.', ['admin', 'hr'])]
    case HrBadgeCreate = 'hr.badge.create';
    #[PermissionDefinition('hr', 'Read edit details for badge', 'Allows authorized users to read edit details for badge.', ['admin', 'hr'])]
    case HrBadgeEdit = 'hr.badge.edit';
    #[PermissionDefinition('hr', 'List badge', 'Allows authorized users to list badge.', ['admin', 'hr'])]
    case HrBadgeIndex = 'hr.badge.index';
    #[PermissionDefinition('hr', 'Create badge', 'Allows authorized users to create badge.', ['admin', 'hr'])]
    case HrBadgeStore = 'hr.badge.store';
    #[PermissionDefinition('hr', 'Badge terms and conditions for dashboard', 'Allows authorized users to badge terms and conditions for dashboard.', ['admin', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case HrBadgeTermsAndConditions = 'hr.badge.terms_and_conditions';
    #[PermissionDefinition('hr', 'Toggle status for badge', 'Allows authorized users to toggle status for badge.', ['admin'])]
    case HrBadgeToggleStatus = 'hr.badge.toggle_status';
    #[PermissionDefinition('hr', 'Update badge', 'Allows authorized users to update badge.', ['admin', 'hr'])]
    case HrBadgeUpdate = 'hr.badge.update';
    #[PermissionDefinition('hr', 'View HR dashboard', 'Read personal attendance, projects, and role-appropriate HR statistics.', ['admin', 'hr', 'accounts', 'employee', 'intern', 'contract', 'manager', 'general-manager', 'sub-manager', 'ta'])]
    case HrDashboardRead = 'hr.dashboard.read';
    #[PermissionDefinition('hr', 'Read creation options for department', 'Allows authorized users to read creation options for department.', ['admin', 'hr'])]
    case HrDepartmentCreate = 'hr.department.create';
    #[PermissionDefinition('hr', 'Delete department', 'Allows authorized users to delete department.', ['admin', 'hr'])]
    case HrDepartmentDestroy = 'hr.department.destroy';
    #[PermissionDefinition('hr', 'Read edit details for department', 'Allows authorized users to read edit details for department.', ['admin', 'hr'])]
    case HrDepartmentEdit = 'hr.department.edit';
    #[PermissionDefinition('hr', 'Fetch designation for department', 'Allows authorized users to fetch designation for department.', ['admin', 'hr'])]
    case HrDepartmentFetchDesignation = 'hr.department.fetch_designation';
    #[PermissionDefinition('hr', 'List department', 'Allows authorized users to list department.', ['admin', 'hr'])]
    case HrDepartmentIndex = 'hr.department.index';
    #[PermissionDefinition('hr', 'View department', 'Allows authorized users to view department.', ['admin', 'hr'])]
    case HrDepartmentShow = 'hr.department.show';
    #[PermissionDefinition('hr', 'Create department', 'Allows authorized users to create department.', ['admin', 'hr'])]
    case HrDepartmentStore = 'hr.department.store';
    #[PermissionDefinition('hr', 'Toggle status for department', 'Allows authorized users to toggle status for department.', ['admin', 'hr'])]
    case HrDepartmentToggleStatus = 'hr.department.toggle_status';
    #[PermissionDefinition('hr', 'Update department', 'Allows authorized users to update department.', ['admin', 'hr'])]
    case HrDepartmentUpdate = 'hr.department.update';
    #[PermissionDefinition('hr', 'Read creation options for designation', 'Allows authorized users to read creation options for designation.', ['admin', 'hr'])]
    case HrDesignationCreate = 'hr.designation.create';
    #[PermissionDefinition('hr', 'Read edit details for designation', 'Allows authorized users to read edit details for designation.', ['admin', 'hr'])]
    case HrDesignationEdit = 'hr.designation.edit';
    #[PermissionDefinition('hr', 'View a designation', 'Read a designation and its organization assignments.', ['admin', 'hr'])]
    case HrDesignationView = 'hr.designation.view';
    #[PermissionDefinition('hr', 'Get sub departments for designation', 'Allows authorized users to get sub departments for designation.', ['admin', 'hr'])]
    case HrDesignationGetSubDepartments = 'hr.designation.get_sub_departments';
    #[PermissionDefinition('hr', 'List designation', 'Allows authorized users to list designation.', ['admin', 'hr'])]
    case HrDesignationIndex = 'hr.designation.index';
    #[PermissionDefinition('hr', 'Create designation', 'Allows authorized users to create designation.', ['admin', 'hr'])]
    case HrDesignationStore = 'hr.designation.store';
    #[PermissionDefinition('hr', 'Toggle status for designation', 'Allows authorized users to toggle status for designation.', ['admin', 'hr'])]
    case HrDesignationToggleStatus = 'hr.designation.toggle_status';
    #[PermissionDefinition('hr', 'Update designation', 'Allows authorized users to update designation.', ['admin', 'hr'])]
    case HrDesignationUpdate = 'hr.designation.update';
    #[PermissionDefinition('hr', 'Delete a designation', 'Delete an unreferenced designation.', ['admin'])]
    case HrDesignationDelete = 'hr.designation.delete';
    #[PermissionDefinition('hr', 'Read creation options for dropdown', 'Allows authorized users to read creation options for dropdown.', ['admin'])]
    case HrDropdownCreate = 'hr.dropdown.create';
    #[PermissionDefinition('hr', 'Delete dropdown', 'Allows authorized users to delete dropdown.', ['admin'])]
    case HrDropdownDestroy = 'hr.dropdown.destroy';
    #[PermissionDefinition('hr', 'Read edit details for dropdown', 'Allows authorized users to read edit details for dropdown.', ['admin'])]
    case HrDropdownEdit = 'hr.dropdown.edit';
    #[PermissionDefinition('hr', 'List dropdown', 'Allows authorized users to list dropdown.', ['admin'])]
    case HrDropdownIndex = 'hr.dropdown.index';
    #[PermissionDefinition('hr', 'Create dropdown', 'Allows authorized users to create dropdown.', ['admin'])]
    case HrDropdownStore = 'hr.dropdown.store';
    #[PermissionDefinition('hr', 'Toggle status for dropdown', 'Allows authorized users to toggle status for dropdown.', ['admin'])]
    case HrDropdownToggleStatus = 'hr.dropdown.toggle_status';
    #[PermissionDefinition('hr', 'Update dropdown', 'Allows authorized users to update dropdown.', ['admin'])]
    case HrDropdownUpdate = 'hr.dropdown.update';
    #[PermissionDefinition('hr', 'Kpi report view for dashboard', 'Allows authorized users to kpi report view for dashboard.', ['admin', 'employee', 'general-manager', 'hr', 'manager'])]
    case HrEmployeeKpiView = 'hr.employee.kpi_view';
    #[PermissionDefinition('hr', 'Filter kpis for assign kpi', 'Allows authorized users to filter kpis for assign kpi.', ['admin'])]
    case HrFilterAssignedkpis = 'hr.filter.assignedkpis';
    #[PermissionDefinition('hr', 'Read creation options for flag', 'Allows authorized users to read creation options for flag.', ['admin', 'hr'])]
    case HrFlagCreate = 'hr.flag.create';
    #[PermissionDefinition('hr', 'Delete flag', 'Allows authorized users to delete flag.', ['admin'])]
    case HrFlagDestroy = 'hr.flag.destroy';
    #[PermissionDefinition('hr', 'Flag earned for dashboard', 'Allows authorized users to flag earned for dashboard.', ['admin', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case HrFlagEarned = 'hr.flag.earned';
    #[PermissionDefinition('hr', 'Read edit details for flag', 'Allows authorized users to read edit details for flag.', ['admin', 'hr'])]
    case HrFlagEdit = 'hr.flag.edit';
    #[PermissionDefinition('hr', 'Fetch reason for flag', 'Allows authorized users to fetch reason for flag.', ['admin', 'hr'])]
    case HrFlagFetchReason = 'hr.flag.fetch_reason';
    #[PermissionDefinition('hr', 'Filter for flag', 'Allows authorized users to filter for flag.', ['admin', 'hr'])]
    case HrFlagFilter = 'hr.flag.filter';
    #[PermissionDefinition('hr', 'List flag', 'Allows authorized users to list flag.', ['admin', 'hr'])]
    case HrFlagIndex = 'hr.flag.index';
    #[PermissionDefinition('hr', 'Logs for flag', 'Allows authorized users to logs for flag.', ['admin', 'hr'])]
    case HrFlagLogs = 'hr.flag.logs';
    #[PermissionDefinition('hr', 'Create flag', 'Allows authorized users to create flag.', ['admin', 'hr'])]
    case HrFlagStore = 'hr.flag.store';
    #[PermissionDefinition('hr', 'Update flag', 'Allows authorized users to update flag.', ['admin', 'hr'])]
    case HrFlagUpdate = 'hr.flag.update';
    #[PermissionDefinition('hr', 'List employee guidelines', 'List internal guidelines shared with the user’s role and department.', ['admin', 'hr', 'accounts', 'employee', 'intern', 'contract', 'manager', 'general-manager', 'sub-manager', 'ta'])]
    case HrGuidelinesList = 'hr.guidelines.list';
    #[PermissionDefinition('hr', 'View employee guideline', 'Read an internal guideline shared with the user’s role and department.', ['admin', 'hr', 'accounts', 'employee', 'intern', 'contract', 'manager', 'general-manager', 'sub-manager', 'ta'])]
    case HrGuidelinesView = 'hr.guidelines.view';
    #[PermissionDefinition('hr', 'Read creation options for headquarter', 'Allows authorized users to read creation options for headquarter.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case HrHeadquartersCreate = 'hr.headquarters.create';
    #[PermissionDefinition('hr', 'Delete headquarter', 'Allows authorized users to delete headquarter.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case HrHeadquartersDelete = 'hr.headquarters.delete';
    #[PermissionDefinition('hr', 'Read edit details for headquarter', 'Allows authorized users to read edit details for headquarter.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case HrHeadquartersEdit = 'hr.headquarters.edit';
    #[PermissionDefinition('hr', 'Fetch filled employees for headquarter', 'Allows authorized users to fetch filled employees for headquarter.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case HrHeadquartersFetchFilledEmployees = 'hr.headquarters.fetch_filled_employees';
    #[PermissionDefinition('hr', 'List headquarter', 'Allows authorized users to list headquarter.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case HrHeadquartersIndex = 'hr.headquarters.index';
    #[PermissionDefinition('hr', 'View a headquarters record', 'Read a headquarters record and its address.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case HrHeadquartersView = 'hr.headquarters.view';
    #[PermissionDefinition('hr', 'Create headquarter', 'Allows authorized users to create headquarter.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case HrHeadquartersStore = 'hr.headquarters.store';
    #[PermissionDefinition('hr', 'Update headquarter', 'Allows authorized users to update headquarter.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case HrHeadquartersUpdate = 'hr.headquarters.update';
    #[PermissionDefinition('hr', 'Read creation options for knowledge base', 'Allows authorized users to read creation options for knowledge base.', ['admin', 'employee', 'intern'])]
    case HrKnowledgeBaseCreate = 'hr.knowledge_base.create';
    #[PermissionDefinition('hr', 'Read edit details for knowledge base', 'Allows authorized users to read edit details for knowledge base.', ['admin', 'employee', 'intern'])]
    case HrKnowledgeBaseEdit = 'hr.knowledge_base.edit';
    #[PermissionDefinition('hr', 'List knowledge base', 'Allows authorized users to list knowledge base.', ['admin', 'employee', 'intern'])]
    case HrKnowledgeBaseIndex = 'hr.knowledge_base.index';
    #[PermissionDefinition('hr', 'Outdate for knowledge base', 'Allows authorized users to outdate for knowledge base.', ['admin', 'employee', 'intern'])]
    case HrKnowledgeBaseOutdate = 'hr.knowledge_base.outdate';
    #[PermissionDefinition('hr', 'View knowledge base', 'Allows authorized users to view knowledge base.', ['admin', 'employee', 'intern'])]
    case HrKnowledgeBaseShow = 'hr.knowledge_base.show';
    #[PermissionDefinition('hr', 'Create knowledge base', 'Allows authorized users to create knowledge base.', ['admin', 'employee', 'intern'])]
    case HrKnowledgeBaseStore = 'hr.knowledge_base.store';
    #[PermissionDefinition('hr', 'Update knowledge base', 'Allows authorized users to update knowledge base.', ['admin', 'employee', 'intern'])]
    case HrKnowledgeBaseUpdate = 'hr.knowledge_base.update';
    #[PermissionDefinition('hr', 'View knowledge base', 'Allows authorized users to view knowledge base.', ['admin', 'employee', 'intern'])]
    case HrKnowledgeBaseView = 'hr.knowledge_base.view';
    #[PermissionDefinition('hr', 'Read creation options for kpi', 'Allows authorized users to read creation options for kpi.', ['admin'])]
    case HrKpiCreate = 'hr.kpi.create';
    #[PermissionDefinition('hr', 'Delete kpi', 'Allows authorized users to delete kpi.', ['admin'])]
    case HrKpiDelete = 'hr.kpi.delete';
    #[PermissionDefinition('hr', 'Read edit details for kpi', 'Allows authorized users to read edit details for kpi.', ['admin'])]
    case HrKpiEdit = 'hr.kpi.edit';
    #[PermissionDefinition('hr', 'Fetch sub departments for kpi', 'Allows authorized users to fetch sub departments for kpi.', ['admin'])]
    case HrKpiFetchSubDepartment = 'hr.kpi.fetch_sub_department';
    #[PermissionDefinition('hr', 'List kpi', 'Allows authorized users to list kpi.', ['admin'])]
    case HrKpiIndex = 'hr.kpi.index';
    #[PermissionDefinition('hr', 'Create kpi', 'Allows authorized users to create kpi.', ['admin'])]
    case HrKpiStore = 'hr.kpi.store';
    #[PermissionDefinition('hr', 'Update kpi', 'Allows authorized users to update kpi.', ['admin'])]
    case HrKpiUpdate = 'hr.kpi.update';
    #[PermissionDefinition('hr', 'Change pin status for notice', 'Allows authorized users to change pin status for notice.', ['accounts', 'admin', 'hr'])]
    case HrNoticeChangePinStatus = 'hr.notice.change_pin_status';
    #[PermissionDefinition('hr', 'Read creation options for notice', 'Allows authorized users to read creation options for notice.', ['accounts', 'admin', 'hr'])]
    case HrNoticeCreate = 'hr.notice.create';
    #[PermissionDefinition('hr', 'Delete notice', 'Allows authorized users to delete notice.', ['admin'])]
    case HrNoticeDelete = 'hr.notice.delete';
    #[PermissionDefinition('hr', 'Read edit details for notice', 'Allows authorized users to read edit details for notice.', ['accounts', 'admin', 'hr'])]
    case HrNoticeEdit = 'hr.notice.edit';
    #[PermissionDefinition('hr', 'Content notices for dashboard', 'Allows authorized users to content notices for dashboard.', ['accounts', 'admin', 'contract', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case HrNoticeGetConsentNotices = 'hr.notice.get_consent_notices';
    #[PermissionDefinition('hr', 'Get consents for notice', 'Allows authorized users to get consents for notice.', ['accounts', 'admin', 'hr'])]
    case HrNoticeGetConsents = 'hr.notice.get_consents';
    #[PermissionDefinition('hr', 'List notice', 'Allows authorized users to list notice.', ['accounts', 'admin', 'hr'])]
    case HrNoticeIndex = 'hr.notice.index';
    #[PermissionDefinition('hr', 'Republish for notice', 'Allows authorized users to republish for notice.', ['accounts', 'admin', 'hr'])]
    case HrNoticeRepublish = 'hr.notice.republish';
    #[PermissionDefinition('hr', 'View notice for dashboard', 'Allows authorized users to view notice for dashboard.', ['accounts', 'admin', 'contract', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case HrNoticeShow = 'hr.notice.show';
    #[PermissionDefinition('hr', 'Create notice', 'Allows authorized users to create notice.', ['accounts', 'admin', 'hr'])]
    case HrNoticeStore = 'hr.notice.store';
    #[PermissionDefinition('hr', 'Store notice consent for dashboard', 'Allows authorized users to store notice consent for dashboard.', ['accounts', 'admin', 'contract', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case HrNoticeStoreNoticeConsent = 'hr.notice.store_notice_consent';
    #[PermissionDefinition('hr', 'Toggle consent for notice', 'Allows authorized users to toggle consent for notice.', ['accounts', 'admin', 'hr'])]
    case HrNoticeToggleConsent = 'hr.notice.toggle_consent';
    #[PermissionDefinition('hr', 'Toggle status for notice', 'Allows authorized users to toggle status for notice.', ['accounts', 'admin', 'hr'])]
    case HrNoticeToggleStatus = 'hr.notice.toggle_status';
    #[PermissionDefinition('hr', 'Update notice', 'Allows authorized users to update notice.', ['accounts', 'admin', 'hr'])]
    case HrNoticeUpdate = 'hr.notice.update';
    #[PermissionDefinition('hr', 'View notice', 'Allows authorized users to view notice.', ['accounts', 'admin', 'hr'])]
    case HrNoticeView = 'hr.notice.view';
    #[PermissionDefinition('hr', 'List observer', 'Allows authorized users to list observer.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case HrObserverLogsList = 'hr.observer_logs.list';
    #[PermissionDefinition('hr', 'Filter for observer', 'Allows authorized users to filter for observer.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case HrObserverLogsListFilter = 'hr.observer_logs.list_filter';
    #[PermissionDefinition('hr', 'Download salary pdf for dashboard', 'Allows authorized users to download salary pdf for dashboard.', ['admin', 'employee', 'general-manager', 'hr', 'intern', 'manager'])]
    case HrSalaryDownloadPdf = 'hr.salary.download_pdf';
    #[PermissionDefinition('hr', 'Send notice for notice', 'Allows authorized users to send notice for notice.', ['accounts', 'admin', 'hr'])]
    case HrSendNotice = 'hr.send.notice';
    #[PermissionDefinition('hr', 'Read creation options for sub department', 'Allows authorized users to read creation options for sub department.', ['admin', 'hr'])]
    case HrSubDepartmentCreate = 'hr.sub_department.create';
    #[PermissionDefinition('hr', 'Read edit details for sub department', 'Allows authorized users to read edit details for sub department.', ['admin', 'hr'])]
    case HrSubDepartmentEdit = 'hr.sub_department.edit';
    #[PermissionDefinition('hr', 'List sub department', 'Allows authorized users to list sub department.', ['admin', 'hr'])]
    case HrSubDepartmentIndex = 'hr.sub_department.index';
    #[PermissionDefinition('hr', 'Create sub department', 'Allows authorized users to create sub department.', ['admin', 'hr'])]
    case HrSubDepartmentStore = 'hr.sub_department.store';
    #[PermissionDefinition('hr', 'Toggle status for sub department', 'Allows authorized users to toggle status for sub department.', ['admin', 'hr'])]
    case HrSubDepartmentToggleStatus = 'hr.sub_department.toggle_status';
    #[PermissionDefinition('hr', 'Update sub department', 'Allows authorized users to update sub department.', ['admin', 'hr'])]
    case HrSubDepartmentUpdate = 'hr.sub_department.update';
    #[PermissionDefinition('hr', 'Delete a sub-department', 'Delete an unreferenced sub-department.', ['admin'])]
    case HrSubDepartmentDelete = 'hr.sub_department.delete';
    #[PermissionDefinition('hr', 'View subDepartment', 'Allows GET /api/v1/sub-department/{id}.', ['admin', 'hr', 'general-manager'])]
    case HrSubDepartmentView = 'hr.sub_department.view';
    #[PermissionDefinition('hr', 'Add member for ticket', 'Allows authorized users to add member for ticket.', ['admin', 'employee', 'hr', 'intern', 'manager'])]
    case HrTicketAddMember = 'hr.ticket.add_member';
    #[PermissionDefinition('hr', 'Assign for ticket', 'Allows authorized users to assign for ticket.', ['admin'])]
    case HrTicketAssign = 'hr.ticket.assign';
    #[PermissionDefinition('hr', 'Assigned tickets for ticket', 'Allows authorized users to assigned tickets for ticket.', ['admin'])]
    case HrTicketAssigned = 'hr.ticket.assigned';
    #[PermissionDefinition('hr', 'Cancel for ticket', 'Allows authorized users to cancel for ticket.', ['admin', 'employee', 'intern'])]
    case HrTicketCancel = 'hr.ticket.cancel';
    #[PermissionDefinition('hr', 'Change status for ticket', 'Allows authorized users to change status for ticket.', ['admin', 'hr'])]
    case HrTicketChangeStatus = 'hr.ticket.change_status';
    #[PermissionDefinition('hr', 'Read creation options for ticket', 'Allows authorized users to read creation options for ticket.', ['admin', 'employee', 'intern', 'manager'])]
    case HrTicketCreate = 'hr.ticket.create';
    #[PermissionDefinition('hr', 'Delete reply for ticket', 'Allows authorized users to delete reply for ticket.', ['admin'])]
    case HrTicketDeleteReply = 'hr.ticket.delete_reply';
    #[PermissionDefinition('hr', 'Delete ticket', 'Allows authorized users to delete ticket.', ['admin', 'employee', 'intern', 'manager'])]
    case HrTicketDestroy = 'hr.ticket.destroy';
    #[PermissionDefinition('hr', 'Download ticket attachment', 'Download a file attached to a visible HR ticket or reply.', ['admin', 'hr', 'employee', 'intern', 'manager'])]
    case HrTicketDownloadAttachment = 'hr.ticket.download_attachment';
    #[PermissionDefinition('hr', 'Fetch category for ticket', 'Allows authorized users to fetch category for ticket.', ['admin', 'employee', 'intern', 'manager'])]
    case HrTicketFetchCategory = 'hr.ticket.fetch_category';
    #[PermissionDefinition('hr', 'Filter for ticket', 'Allows authorized users to filter for ticket.', ['admin', 'hr'])]
    case HrTicketFilter = 'hr.ticket.filter';
    #[PermissionDefinition('hr', 'List ticket', 'Allows authorized users to list ticket.', ['admin', 'employee', 'hr', 'intern', 'manager'])]
    case HrTicketIndex = 'hr.ticket.index';
    #[PermissionDefinition('hr', 'Remove members for ticket', 'Allows authorized users to remove members for ticket.', ['admin', 'employee', 'hr', 'intern', 'manager'])]
    case HrTicketRemoveMembers = 'hr.ticket.remove_members';
    #[PermissionDefinition('hr', 'Reply for ticket', 'Allows authorized users to reply for ticket.', ['admin', 'employee', 'hr', 'intern'])]
    case HrTicketReply = 'hr.ticket.reply';
    #[PermissionDefinition('hr', 'Create ticket', 'Allows authorized users to create ticket.', ['admin', 'employee', 'intern', 'manager'])]
    case HrTicketStore = 'hr.ticket.store';
    #[PermissionDefinition('hr', 'View ticket', 'Allows authorized users to view ticket.', ['admin', 'employee', 'hr', 'intern', 'manager'])]
    case HrTicketView = 'hr.ticket.view';
    #[PermissionDefinition('hr', 'Read creation options for ticket category', 'Allows authorized users to read creation options for ticket category.', ['admin'])]
    case HrTicketCategoryCreate = 'hr.ticket_category.create';
    #[PermissionDefinition('hr', 'Read edit details for ticket category', 'Allows authorized users to read edit details for ticket category.', ['admin'])]
    case HrTicketCategoryEdit = 'hr.ticket_category.edit';
    #[PermissionDefinition('hr', 'List ticket category', 'Allows authorized users to list ticket category.', ['admin'])]
    case HrTicketCategoryIndex = 'hr.ticket_category.index';
    #[PermissionDefinition('hr', 'Create ticket category', 'Allows authorized users to create ticket category.', ['admin'])]
    case HrTicketCategoryStore = 'hr.ticket_category.store';
    #[PermissionDefinition('hr', 'Toggle status for ticket category', 'Allows authorized users to toggle status for ticket category.', ['admin'])]
    case HrTicketCategoryToggleStatus = 'hr.ticket_category.toggle_status';
    #[PermissionDefinition('hr', 'Update ticket category', 'Allows authorized users to update ticket category.', ['admin'])]
    case HrTicketCategoryUpdate = 'hr.ticket_category.update';
    #[PermissionDefinition('hr', 'Knowledge base create', 'Allows the knowledge base create operation within hr.', ['admin', 'employee', 'intern'])]
    case KnowledgeBaseCreate = 'knowledge_base_create';
    #[PermissionDefinition('hr', 'Knowledge base create all', 'Allows the knowledge base create all operation within hr.', ['admin'])]
    case KnowledgeBaseCreateAll = 'knowledge_base_create_all';
    #[PermissionDefinition('hr', 'Knowledge base read', 'Allows the knowledge base read operation within hr.', ['admin', 'employee', 'intern'])]
    case KnowledgeBaseRead = 'knowledge_base_read';
    #[PermissionDefinition('hr', 'Knowledge base read all', 'Allows the knowledge base read all operation within hr.', ['admin'])]
    case KnowledgeBaseReadAll = 'knowledge_base_read_all';
    #[PermissionDefinition('hr', 'Knowledge base update', 'Allows the knowledge base update operation within hr.', ['admin', 'employee', 'intern'])]
    case KnowledgeBaseUpdate = 'knowledge_base_update';
    #[PermissionDefinition('hr', 'Knowledge base update all', 'Allows the knowledge base update all operation within hr.', ['admin'])]
    case KnowledgeBaseUpdateAll = 'knowledge_base_update_all';
    #[PermissionDefinition('hr', 'Kpi create', 'Allows the kpi create operation within hr.', ['admin'])]
    case KpiCreate = 'kpi_create';
    #[PermissionDefinition('hr', 'Kpi delete', 'Allows the kpi delete operation within hr.', ['admin'])]
    case KpiDelete = 'kpi_delete';
    #[PermissionDefinition('hr', 'Kpi read', 'Allows the kpi read operation within hr.', ['admin'])]
    case KpiRead = 'kpi_read';
    #[PermissionDefinition('hr', 'Kpi report create', 'Allows the kpi report create operation within hr.', ['admin'])]
    case KpiReportCreate = 'kpi_report_create';
    #[PermissionDefinition('hr', 'Kpi report delete', 'Allows the kpi report delete operation within hr.', ['admin'])]
    case KpiReportDelete = 'kpi_report_delete';
    #[PermissionDefinition('hr', 'Kpi report read', 'Allows the kpi report read operation within hr.', ['admin'])]
    case KpiReportRead = 'kpi_report_read';
    #[PermissionDefinition('hr', 'Kpi report update', 'Allows the kpi report update operation within hr.', ['admin'])]
    case KpiReportUpdate = 'kpi_report_update';
    #[PermissionDefinition('hr', 'Kpi update', 'Allows the kpi update operation within hr.', ['admin'])]
    case KpiUpdate = 'kpi_update';
    #[PermissionDefinition('hr', 'Notice read consents', 'Allows the notice read consents operation within hr.', ['admin'])]
    case NoticeReadConsents = 'notice.read_consents';
    #[PermissionDefinition('hr', 'Notice toggle consent', 'Allows the notice toggle consent operation within hr.', ['admin'])]
    case NoticeToggleConsent = 'notice.toggle_consent';
    #[PermissionDefinition('hr', 'Notice create', 'Allows the notice create operation within hr.', ['accounts', 'admin', 'hr'])]
    case NoticeCreate = 'notice_create';
    #[PermissionDefinition('hr', 'Notice delete', 'Allows the notice delete operation within hr.', ['admin'])]
    case NoticeDelete = 'notice_delete';
    #[PermissionDefinition('hr', 'Notice read', 'Allows the notice read operation within hr.', ['accounts', 'admin', 'hr'])]
    case NoticeRead = 'notice_read';
    #[PermissionDefinition('hr', 'Notice update', 'Allows the notice update operation within hr.', ['accounts', 'admin', 'hr'])]
    case NoticeUpdate = 'notice_update';
    #[PermissionDefinition('hr', 'Observer logs view', 'Allows the observer logs view operation within hr.', ['accounts', 'admin', 'general-manager', 'hr', 'ta'])]
    case ObserverLogsView = 'observer_logs.view';
    #[PermissionDefinition('hr', 'Manage HR settings', 'Read and maintain HR workflow settings.', ['admin'])]
    case SettingDashboard = 'setting_dashboard';
    #[PermissionDefinition('hr', 'Sub department create', 'Allows the sub department create operation within hr.', ['admin'])]
    case SubDepartmentCreate = 'sub_department_create';
    #[PermissionDefinition('hr', 'Sub department read', 'Allows the sub department read operation within hr.', ['admin', 'hr'])]
    case SubDepartmentRead = 'sub_department_read';
    #[PermissionDefinition('hr', 'Sub department update', 'Allows the sub department update operation within hr.', ['admin'])]
    case SubDepartmentUpdate = 'sub_department_update';
    #[PermissionDefinition('hr', 'Ticket assign', 'Allows the ticket assign operation within hr.', ['admin'])]
    case TicketAssign = 'ticket.assign';
    #[PermissionDefinition('hr', 'Ticket cancel', 'Allows the ticket cancel operation within hr.', ['admin', 'employee', 'intern'])]
    case TicketCancel = 'ticket.cancel';
    #[PermissionDefinition('hr', 'Ticket chat', 'Allows the ticket chat operation within hr.', ['admin', 'employee', 'hr', 'intern'])]
    case TicketChat = 'ticket.chat';
    #[PermissionDefinition('hr', 'Ticket create', 'Allows the ticket create operation within hr.', ['admin', 'employee', 'intern', 'manager'])]
    case TicketCreate = 'ticket.create';
    #[PermissionDefinition('hr', 'Ticket delete', 'Allows the ticket delete operation within hr.', ['admin', 'employee', 'intern', 'manager'])]
    case TicketDelete = 'ticket.delete';
    #[PermissionDefinition('hr', 'Ticket read', 'Allows the ticket read operation within hr.', ['admin', 'employee', 'hr', 'intern', 'manager'])]
    case TicketRead = 'ticket.read';
    #[PermissionDefinition('hr', 'Ticket read assigned', 'Allows the ticket read assigned operation within hr.', ['admin'])]
    case TicketReadAssigned = 'ticket.read_assigned';
    #[PermissionDefinition('hr', 'Ticket status update', 'Allows the ticket status update operation within hr.', ['admin', 'hr'])]
    case TicketStatusUpdate = 'ticket.status_update';
    #[PermissionDefinition('hr', 'Ticket support view', 'Allows the ticket support view operation within hr.', ['admin', 'hr'])]
    case TicketSupportView = 'ticket.support_view';
    #[PermissionDefinition('hr', 'Ticket category create', 'Allows the ticket category create operation within hr.', ['admin'])]
    case TicketCategoryCreate = 'ticket_category.create';
    #[PermissionDefinition('hr', 'Ticket category read', 'Allows the ticket category read operation within hr.', ['admin'])]
    case TicketCategoryRead = 'ticket_category.read';
    #[PermissionDefinition('hr', 'Ticket category update', 'Allows the ticket category update operation within hr.', ['admin'])]
    case TicketCategoryUpdate = 'ticket_category.update';

    public function definition(): PermissionDefinition
    {
        $attributes = (new ReflectionEnumUnitCase(self::class, $this->name))->getAttributes(PermissionDefinition::class);
        $definition = $attributes[0] ?? throw new LogicException("Permission {$this->name} is missing its definition.");

        return $definition->newInstance();
    }

    /** @return list<string> */
    public static function modules(): array
    {
        return array_values(array_unique(array_map(
            static fn (self $permission): string => $permission->definition()->module,
            self::cases(),
        )));
    }

    public function middleware(self ...$alternatives): string
    {
        $permissions = array_map(static fn (self $permission): string => $permission->value, [$this, ...$alternatives]);

        return 'permission:'.implode('|', $permissions);
    }
}
