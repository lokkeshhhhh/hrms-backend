<?php

use App\Enums\Permission;
use App\Http\Controllers\Api\Employee\EmployeeAccountController;
use App\Http\Controllers\Api\Employee\EmployeeCardController;
use App\Http\Controllers\Api\Employee\EmployeeCareerHistoryController;
use App\Http\Controllers\Api\Employee\EmployeeCodeController;
use App\Http\Controllers\Api\Employee\EmployeeController;
use App\Http\Controllers\Api\Employee\EmployeeDetailsController;
use App\Http\Controllers\Api\Employee\EmployeeDocumentController;
use App\Http\Controllers\Api\Employee\EmployeeLifecycleController;
use App\Http\Controllers\Api\Employee\EmployeeReferenceController;
use App\Http\Controllers\Api\Employee\EmploymentLetterController;
use App\Http\Controllers\Api\Employee\OffboardingController;
use App\Http\Controllers\Api\Employee\OnboardingController;
use App\Http\Controllers\Api\Hr\DepartmentController;
use App\Http\Controllers\Api\Hr\DesignationController;
use App\Http\Controllers\Api\Hr\EmployeePortalController;
use App\Http\Controllers\Api\Hr\HeadquarterController;
use App\Http\Controllers\Api\Hr\SubDepartmentController;
use App\Http\Middleware\FormatApiResponse;
use Illuminate\Support\Facades\Route;

// Public candidate document submission
Route::controller(EmployeeDocumentController::class)->middleware([FormatApiResponse::class, 'throttle:15,1'])->group(function () {
    Route::prefix('employee-onboarding')->group(function () {
        Route::get('{hashedID}', 'uploadDocumentsReferences')->name('employee.uploadDocumentsReferences');
        Route::post('submissions', 'storeDocumentsAndReferences')->name('employee.storeDocumentsAndReferences');
    });
});

// TODO:: QR based attendance api (to be implemented here, as of now checks card's validity and returns employee details)
Route::get('employee-card-verification/{employee}', [EmployeeCardController::class, 'verify'])->whereUuid('employee')->middleware(['signed:relative', 'throttle:20,1'])->name('employees.card.verify');

Route::prefix('employees')->middleware([FormatApiResponse::class, 'auth:sanctum', 'active.user'])->group(function () {
    // Employee directory
    Route::controller(EmployeeController::class)->name('employee.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware([Permission::EmployeeView->middleware(), Permission::EmployeeDirectoryAccess->middleware()]);
        Route::get('{id}', 'view')->name('view')->whereUuid('id')->middleware([Permission::EmployeeProfileView->middleware(), Permission::EmployeeDirectoryAccess->middleware()]);
        Route::delete('{id}', 'destroy')->name('destroy')->whereUuid('id')->middleware([Permission::EmployeeRecordDelete->middleware(), Permission::EmployeeDelete->middleware()]);
    });

    Route::controller(EmployeeCodeController::class)->group(function () {
        Route::get('settings/code', 'show')->middleware(Permission::EmployeePolicyManage->middleware());
        Route::put('settings/code', 'update')->middleware(Permission::EmployeePolicyManage->middleware());
        Route::get('settings/code/options', 'options')->middleware(Permission::EmployeePolicyManage->middleware());
        Route::get('code/next', 'next')->name('employee.code.next')->middleware(Permission::EmployeeCodeAssign->middleware());
        Route::get('{employee}/code/preview', 'preview')->whereUuid('employee')->middleware(Permission::EmployeeCodeAssign->middleware());
        Route::post('{employee}/code', 'assign')->whereUuid('employee')->middleware(Permission::EmployeeCodeAssign->middleware());
    });

    Route::controller(EmployeeLifecycleController::class)->group(function () {
        Route::get('settings/onboarding', 'onboardingPolicy')->middleware(Permission::EmployeePolicyManage->middleware());
        Route::put('settings/onboarding', 'updateOnboardingPolicy')->middleware(Permission::EmployeePolicyManage->middleware());
        Route::get('settings/probation', 'probationPolicy')->middleware(Permission::EmployeePolicyManage->middleware());
        Route::put('settings/probation', 'updateProbationPolicy')->middleware(Permission::EmployeePolicyManage->middleware());
        Route::get('{employee}/onboarding/readiness', 'readiness')->whereUuid('employee')->middleware(Permission::EmployeeOnboardingReview->middleware());
        Route::post('{employee}/onboarding/approvals', 'approve')->whereUuid('employee');
        Route::post('{employee}/onboarding/exceptions', 'recordException')->whereUuid('employee')->middleware(Permission::EmployeeOnboardingException->middleware());
        Route::post('{employee}/onboarding/complete', 'complete')->whereUuid('employee')->middleware(Permission::EmployeeOnboardingReview->middleware());
        Route::delete('{employee}/onboarding/invitation', 'revokeInvitation')->whereUuid('employee')->middleware(Permission::EmployeeOnboardingInvitationSend->middleware());
        Route::post('{employee}/probation/reviews', 'reviewProbation')->whereUuid('employee');
        Route::post('{employee}/probation/extensions', 'extendProbation')->whereUuid('employee')->middleware(Permission::EmployeeProbationReview->middleware());
        Route::post('{employee}/probation/confirm', 'confirmProbation')->whereUuid('employee')->middleware(Permission::EmployeeProbationReview->middleware());
    });

    // Onboarding
    Route::controller(OnboardingController::class)->group(function () {
        Route::post('/', 'storeInitialData')->name('adminemployee.store')->middleware([Permission::EmployeeOnboardingCreate->middleware(), Permission::EmployeeCreate->middleware()]);
        Route::post('onboarding/direct', 'store')->name('employee.store')->middleware([Permission::EmployeeOnboardingCreateWithAccount->middleware(), Permission::EmployeeCreate->middleware()]);
        Route::post('onboarding/invitations', 'sendJoiningConfirmationEmail')->name('employee.sendJoiningConfirmationEmail')->middleware(Permission::EmployeeOnboardingInvitationSend->middleware());
        Route::post('onboarding/invitations/resend', 'resendExpiredLink')->name('employee.resendExpiredLink')->middleware(Permission::EmployeeOnboardingInvitationResend->middleware());
        Route::post('{employee}/onboarding/activate', 'activateEmployee')->name('employee.activate')->whereUuid('employee')->middleware(Permission::EmployeeActivate->middleware());
    });

    // Onboarding record removal
    Route::controller(EmployeeController::class)->name('employee.')->group(function () {
        Route::delete('{id}/onboarding', 'destroyNew')->name('destroyNew')->whereUuid('id')->middleware([Permission::EmployeeOnboardingDelete->middleware(), Permission::EmployeeDelete->middleware()]);
    });

    // Document types
    Route::controller(EmployeeDocumentController::class)->prefix('document-types')->name('employeeDocumentTypes.')->group(function () {
        Route::get('/', 'documentTypes')->name('index')->middleware(Permission::EmployeeDocumentTypesView->middleware());
        Route::post('/', 'storeDocumentType')->name('store')->middleware(Permission::EmployeeDocumentTypesCreate->middleware());
        Route::post('{employeeDocumentType}', 'updateDocumentType')->name('update')->whereUuid('employeeDocumentType')->middleware(Permission::EmployeeDocumentTypesUpdate->middleware());
        Route::patch('{employeeDocumentType}/status', 'toggleDocumentTypeStatus')->name('toggleStatus')->whereUuid('employeeDocumentType')->middleware(Permission::EmployeeDocumentTypesStatusUpdate->middleware());
    });

    // Employee documents
    Route::controller(EmployeeDocumentController::class)->prefix('documents')->name('employee.')->group(function () {
        Route::post('search', 'uploadedDocuments')->name('documentsIndex')->middleware(Permission::EmployeeDocumentsView->middleware());
        Route::get('{employeeDocument}/download', 'download')->name('documents.download')->whereUuid('employeeDocument')->middleware(Permission::EmployeeDocumentsDownload->middleware());
        Route::get('{employeeDocument}/download-link', 'downloadLink')->whereUuid('employeeDocument')->middleware(Permission::EmployeeDocumentsDownload->middleware());
        Route::get('{employeeDocument}/temporary-download', 'temporaryDownload')->name('documents.temporary-download')
            ->whereUuid('employeeDocument')->middleware(['signed:relative', Permission::EmployeeDocumentsDownload->middleware()]);
        Route::get('requests/{documentRequest}/submissions', 'submissions')->name('documents.submissions')->whereUuid('documentRequest')->middleware(Permission::EmployeeDocumentsView->middleware());
        Route::post('remarks', 'fetchEmployeeDocumentRemarks')->name('viewDocumentRemarks')->middleware(Permission::EmployeeDocumentRemarksView->middleware());
        Route::post('upload', 'hrDocumentUpload')->name('hrDocumentUpload')->middleware(Permission::EmployeeDocumentsUpload->middleware());
        Route::post('additional-uploads', 'hrAdditionalDocumentUpload')->name('hrAdditionalDocumentUpload')->middleware(Permission::EmployeeDocumentsAdd->middleware());
        Route::post('verify', 'toggleDocVerificationStatus')->name('toggleDocVerificationStatus')->middleware(Permission::EmployeeDocumentsVerify->middleware());
        Route::post('physical-receipt', 'markDocumentAsReceived')->name('markDocumentAsReceived')->middleware(Permission::EmployeeDocumentsReceive->middleware());
        Route::post('remove', 'removeDocumentRecord')->name('removeDocumentRecord')->middleware([Permission::EmployeeDocumentsDelete->middleware(), Permission::EmployeeDocumentsDeleteAccess->middleware()]);
    });

    // Replacement document invitations
    Route::controller(OnboardingController::class)->prefix('documents')->name('employee.')->group(function () {
        Route::post('replacement-invitations', 'resendForRejectedDocuments')->name('resendForRejectedDocuments')->middleware(Permission::EmployeeDocumentsRequestReplacement->middleware());
    });

    // Employee references
    Route::controller(EmployeeReferenceController::class)->name('employee.')->group(function () {
        Route::post('references/search', 'references')->name('referencesIndex')->middleware(Permission::EmployeeReferencesView->middleware());
        Route::post('{employee}/references', 'hrReferenceAdd')->name('hrReferenceAdd')->whereUuid('employee')->middleware(Permission::EmployeeReferencesCreate->middleware());
        Route::post('references/verify', 'updateReferenceVerification')->name('updateReferenceVerification')->middleware(Permission::EmployeeReferencesVerify->middleware());
    });

    // Employee details
    Route::controller(EmployeeDetailsController::class)->prefix('{employee}')->name('employee.')->where(['employee' => '[0-9a-fA-F]{8}-(?:[0-9a-fA-F]{4}-){3}[0-9a-fA-F]{12}'])->group(function () {
        Route::post('personal-details', 'personalDetails')->name('personalDetails')->middleware(Permission::EmployeePersonalDetailsUpdate->middleware());
        Route::post('emergency-details', 'emergencyDetails')->name('emergencyDetails')->middleware(Permission::EmployeeEmergencyContactsUpdate->middleware());
        Route::post('address-details', 'addressDetails')->name('addressDetails')->middleware(Permission::EmployeeAddressUpdate->middleware());
        Route::post('work-details', 'workDetails')->name('workDetails')->middleware(Permission::EmployeeWorkDetailsUpdate->middleware());
        Route::post('work-settings', 'additionalWorkDetails')->name('additionalWorkDetails')->middleware(Permission::EmployeeWorkSettingsUpdate->middleware());
        Route::post('banking-details', 'bankingDetails')->name('bankingDetails')->middleware(Permission::EmployeeBankingUpdate->middleware());
        Route::post('salary-details', 'salaryDetails')->name('salaryDetails')->middleware(Permission::EmployeeSalaryDetailsUpdate->middleware());
    });

    // Employee lookups
    Route::controller(EmployeeController::class)->prefix('lookups')->name('employee.')->group(function () {
        Route::post('pincode', 'pincode')->name('pincode')->middleware(Permission::EmployeePincodeLookup->middleware());
        Route::post('organization', 'organizationOptions')->name('fetchSubDepartmentAndDesignation')->middleware(Permission::EmployeeOrganizationView->middleware(Permission::EmployeeCareerLookupsView, Permission::HrDesignationGetSubDepartments));
        Route::post('salary-bifurcation', 'fetchActiveBifurcation')->name('fetchActiveBifurcation')->middleware(Permission::EmployeeSalaryBifurcationView->middleware());
        Route::post('salaries', 'salaries')->name('salaries')->middleware(Permission::EmployeeSalariesView->middleware());
    });

    // Work location
    Route::controller(EmployeeController::class)->name('employee.')->group(function () {
        Route::post('work-location', 'wfhStatusUpdate')->name('wfhStatusUpdate')->middleware(Permission::EmployeeWorkLocationUpdate->middleware());
    });

    // Accounts and mailboxes
    Route::controller(EmployeeAccountController::class)->name('employee.')->group(function () {
        Route::post('{employee}/account', 'createNewUser')->name('createNewUser')->whereUuid('employee')->middleware([Permission::EmployeeAccountCreate->middleware(), Permission::EmployeeCreate->middleware()]);
        Route::post('{employee}/account/suspension', 'toggleStatus')->name('toggleStatus')->whereUuid('employee')->middleware([Permission::EmployeeAccountSuspensionUpdate->middleware(), Permission::EmployeeUpdate->middleware()]);
        Route::put('{employee}/work-email', 'updateWorkEmail')->whereUuid('employee')->middleware(Permission::EmployeeWorkEmailUpdate->middleware());
        Route::post('{employee}/account/setup-invitation', 'resendSetup')->whereUuid('employee')->middleware(Permission::EmployeeAccountCreate->middleware());
        Route::get('{employee}/mailbox', 'mailboxStatus')->whereUuid('employee')->middleware(Permission::EmployeeMailboxManage->middleware());
        Route::put('{employee}/mailbox/suspension', 'suspendMailbox')->whereUuid('employee')->middleware(Permission::EmployeeMailboxManage->middleware());
        Route::post('settings/mailbox/test', 'testMailbox')->middleware(Permission::EmployeeMailboxManage->middleware());
        Route::post('{employee}/mailbox', 'createMailAccount')->name('createEmail')->whereUuid('employee')->middleware(Permission::EmployeeMailboxCreate->middleware());
    });

    // Employee self-service
    Route::controller(EmployeePortalController::class)->prefix('me')->group(function () {
        Route::get('profile', 'profile')->name('profile')->middleware(Permission::EmployeeOwnProfileView->middleware());
        Route::post('preferences', 'configUpdate')->name('user.configUpdate')->middleware(Permission::EmployeeOwnPreferencesUpdate->middleware());
        Route::post('password', 'changePassword')->name('user.changePassword')->middleware(Permission::EmployeeOwnPasswordUpdate->middleware());
        Route::post('mailbox/password', 'changeMailPassword')->name('user.changeMailPassword')->middleware(Permission::EmployeeOwnMailboxPasswordUpdate->middleware());
        Route::get('activity', 'activityLog')->name('activityLog')->middleware(Permission::EmployeeOwnActivityView->middleware());
    });

    // Employee profile photo
    Route::controller(EmployeeController::class)->prefix('me')->name('employee.')->group(function () {
        Route::post('profile/photo', 'updateProfile')->name('updateProfile')->middleware(Permission::EmployeeOwnProfileUpdate->middleware());
    });

    // Employee ID cards and profile photo downloads
    Route::controller(EmployeeCardController::class)->group(function () {
        Route::get('settings/id-card', 'template')->middleware(Permission::EmployeePolicyManage->middleware());
        Route::put('settings/id-card', 'configure')->middleware(Permission::EmployeePolicyManage->middleware());
        Route::post('settings/id-card/logo', 'logo')->middleware(Permission::EmployeePolicyManage->middleware());
        Route::get('{employee}/id-card', 'preview')->whereUuid('employee')->middleware(Permission::EmployeeCardView->middleware());
        Route::get('{employee}/id-card/pdf', 'pdf')->whereUuid('employee')->middleware(Permission::EmployeeCardView->middleware());
        Route::get('me/id-card', 'ownPreview')->middleware(Permission::EmployeeOwnProfileView->middleware());
        Route::get('me/id-card/pdf', 'ownPdf')->middleware(Permission::EmployeeOwnProfileView->middleware());
        Route::get('{employee}/profile/photo', 'photo')->whereUuid('employee')->name('employee.profile.photo')->middleware([
            Permission::EmployeeProfileView->middleware(), Permission::EmployeeDirectoryAccess->middleware(),
        ]);
        Route::get('me/profile/photo', 'ownPhoto')->name('employee.profile.own-photo')->middleware(Permission::EmployeeOwnProfileView->middleware());
    });

    // Career history
    // TODO:: Needs separate revemp.
    Route::controller(EmployeeCareerHistoryController::class)->prefix('career')->group(function () {
        Route::get('/', 'index')->name('employees.career.index')->middleware(Permission::EmployeeCareerViewAll->middleware(Permission::EmployeeCareerView, Permission::EmployeeOwnCareerView));
        Route::post('/', 'store')->name('employee.career.store')->middleware(Permission::EmployeeCareerCreate->middleware());
        Route::get('{id}', 'view')->name('employee.career.view')->whereUuid('id')->middleware(Permission::EmployeeCareerRecordView->middleware());
        Route::post('{id}', 'edit')->name('employee.career.edit')->whereUuid('id')->middleware(Permission::EmployeeCareerUpdate->middleware());
        Route::post('notifications', 'mail')->name('employee.career.mail')->middleware(Permission::EmployeeCareerNotify->middleware());
        Route::post('revoke', 'revokeCareer')->name('employee.career.revoke')->middleware([Permission::EmployeeCareerRevoke->middleware(), Permission::EmployeeCareerRevokeAccess->middleware()]);
    });

    Route::post('employment/convert', [EmployeeDetailsController::class, 'convertToEmployee'])->name('employee.convertToEmployee')->middleware([Permission::EmployeeEmploymentConvert->middleware(), Permission::EmployeeUpdate->middleware()]);

    // Offboarding requests
    Route::controller(OffboardingController::class)->prefix('offboarding')->name('employee.')->group(function () {
        Route::post('resignations', 'resignationProcess')->name('resignationProcess')->middleware(Permission::EmployeeResignationCreate->middleware());
        Route::post('resignations/update', 'updateResignationDetails')->name('updateResignationDetails')->middleware(Permission::EmployeeResignationUpdate->middleware());
        Route::post('resignations/revoke', 'revokeResignation')->name('revokeResignation')->middleware(Permission::EmployeeResignationRevoke->middleware());
        Route::post('complete', 'finishDeboard')->name('finishDeboarding')->middleware(Permission::EmployeeOffboardingComplete->middleware());
    });

    Route::get('settings/offboarding', [OffboardingController::class, 'policy'])->middleware(Permission::EmployeePolicyManage->middleware());
    Route::put('settings/offboarding', [OffboardingController::class, 'updatePolicy'])->middleware(Permission::EmployeePolicyManage->middleware());

    // Notice and settlement
    Route::controller(OffboardingController::class)->prefix('{employee}/offboarding')->name('employee.')->where(['employee' => '[0-9a-fA-F]{8}-(?:[0-9a-fA-F]{4}-){3}[0-9a-fA-F]{12}'])->group(function () {
        Route::post('notice-period', 'extendNoticePeriod')->name('extendNoticePeriod')->middleware(Permission::EmployeeNoticePeriodExtend->middleware());
        Route::get('dues', 'duesData')->name('duesData')->middleware(Permission::EmployeeDuesView->middleware());
        Route::get('readiness', 'readiness')->middleware(Permission::EmployeeOffboardingReview->middleware());
        Route::post('reviews', 'review')->middleware(Permission::EmployeeOffboardingReview->middleware());
        Route::get('settlement', 'settlement')->middleware(Permission::EmployeeDuesView->middleware());
        Route::put('settlement/calculation', 'calculate')->middleware(Permission::EmployeeSettlementCalculate->middleware());
        Route::post('settlement/approval', 'approve')->middleware(Permission::EmployeeSettlementApprove->middleware());
        Route::post('settlement/payment', 'recordPayment')->middleware(Permission::EmployeeSettlementPayment->middleware());
        Route::post('settlement', 'completeFnf')->name('completeFnf')->middleware(Permission::EmployeeSettlementComplete->middleware());
    });

    // Letter requests
    Route::controller(EmploymentLetterController::class)->prefix('letters')->name('employee.')->group(function () {
        Route::post('offer', 'generateOfferLetter')->name('generateOfferLetter')->middleware(Permission::EmployeeOfferLetterGenerate->middleware());
        Route::post('experience', 'printExperienceLetter')->name('printExperienceLetter')->middleware(Permission::EmployeeExperienceLetterGenerate->middleware());
        Route::post('relieving', 'printRelievingLetter')->name('printRelievingLetter')->middleware(Permission::EmployeeRelievingLetterGenerate->middleware());
    });

    // Employee letters and forms
    Route::controller(EmploymentLetterController::class)->prefix('{id}/letters')->name('employee.')->where(['id' => '[0-9a-fA-F]{8}-(?:[0-9a-fA-F]{4}-){3}[0-9a-fA-F]{12}'])->group(function () {
        Route::get('appointment', 'printAppointmentLetter')->name('printAppointmentLetter')->middleware(Permission::EmployeeAppointmentLetterGenerate->middleware());
        Route::get('agreement', 'printAgreementV2')->name('printAgreement')->middleware(Permission::EmployeeAgreementGenerate->middleware());
        Route::get('asset-policy', 'printAssetPolicy')->name('printAssetPolicy')->middleware(Permission::EmployeeAssetPolicyGenerate->middleware());
        Route::get('relieving', 'relievingLetter')->name('relievingLetter')->middleware(Permission::EmployeeRelievingLetterView->middleware());
        Route::get('intern-certificate', 'printInternCertificate')->name('printInternCertificate')->middleware(Permission::EmployeeInternCertificateGenerate->middleware());
        Route::get('certificate', 'printCertificate')->name('printCertificate')->middleware(Permission::EmployeeCertificateGenerate->middleware());
        Route::get('consent', 'printConsent')->name('printConsent')->middleware(Permission::EmployeeConsentLetterGenerate->middleware());
        Route::get('document-consent', 'printDocumentConsent')->name('documentConsent')->middleware(Permission::EmployeeDocumentConsent->middleware());
        Route::get('settlement', 'printFnfSettlement')->name('printFnfSettlement')->middleware(Permission::EmployeeSettlementLetterGenerate->middleware());
        Route::get('acknowledgement', 'printAcknowledgementLetter')->name('printAcknowledgementLetter')->middleware(Permission::EmployeeAcknowledgementLetterGenerate->middleware());
        Route::get('intern-acknowledgement', 'printInternAcknowledgementLetter')->name('printInternAcknowledgementLetter')->middleware(Permission::EmployeeInternAcknowledgementGenerate->middleware());
        Route::get('exit-interview', 'printExitInterview')->name('printExitInterview')->middleware(Permission::EmployeeExitInterviewGenerate->middleware());
    });
});

// Organization catalogs used by the employee lifecycle.
Route::middleware([FormatApiResponse::class, 'auth:sanctum', 'active.user'])->group(function () {
    Route::controller(DepartmentController::class)->prefix('department')->name('department.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware([Permission::HrDepartmentIndex->middleware(), Permission::DepartmentRead->middleware()]);
        Route::post('/', 'store')->name('store')->middleware([Permission::HrDepartmentStore->middleware(), Permission::DepartmentRead->middleware(), Permission::DepartmentCreate->middleware()]);
        Route::post('toggleStatus', 'toggleStatus')->name('toggleStatus')->middleware([Permission::HrDepartmentToggleStatus->middleware(), Permission::DepartmentRead->middleware(), Permission::DepartmentUpdate->middleware()]);
        Route::post('fetchDesignation', 'fetchDesignation')->name('fetchDesignation')->middleware([Permission::HrDepartmentFetchDesignation->middleware(), Permission::DepartmentRead->middleware()]);
        Route::get('{department}', 'show')->name('show')->whereUuid('department')->middleware([Permission::HrDepartmentShow->middleware(), Permission::DepartmentRead->middleware()]);
        Route::patch('{department}', 'update')->name('update')->whereUuid('department')->middleware([Permission::HrDepartmentUpdate->middleware(), Permission::DepartmentRead->middleware(), Permission::DepartmentUpdate->middleware()]);
        Route::delete('{department}', 'destroy')->name('destroy')->whereUuid('department')->middleware([Permission::HrDepartmentDestroy->middleware(), Permission::DepartmentRead->middleware(), Permission::DepartmentUpdate->middleware()]);
    });

    Route::controller(SubDepartmentController::class)->name('subDepartment.')->group(function () {
        Route::get('sub-departments', 'index')->name('index')->middleware([Permission::HrSubDepartmentIndex->middleware(), Permission::SubDepartmentRead->middleware()]);
        Route::prefix('sub-department')->group(function () {
            Route::post('store', 'store')->name('store')->middleware([Permission::HrSubDepartmentStore->middleware(), Permission::SubDepartmentRead->middleware(), Permission::SubDepartmentCreate->middleware()]);
            Route::post('status', 'toggleStatus')->name('toggleStatus')->middleware([Permission::HrSubDepartmentToggleStatus->middleware(), Permission::SubDepartmentRead->middleware(), Permission::SubDepartmentUpdate->middleware()]);
            Route::get('{subDepartment}', 'view')->name('view')->whereUuid('subDepartment')->middleware(Permission::HrSubDepartmentView->middleware());
            Route::patch('{subDepartment}', 'update')->name('update')->whereUuid('subDepartment')->middleware([Permission::HrSubDepartmentUpdate->middleware(), Permission::SubDepartmentRead->middleware(), Permission::SubDepartmentUpdate->middleware()]);
            Route::delete('{subDepartment}', 'destroy')->name('destroy')->whereUuid('subDepartment')->middleware(Permission::HrSubDepartmentDelete->middleware());
        });
    });

    Route::controller(DesignationController::class)->prefix('designation')->name('designation.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware([Permission::HrDesignationIndex->middleware(), Permission::DesignationRead->middleware()]);
        Route::post('store', 'store')->name('store')->middleware([Permission::HrDesignationStore->middleware(), Permission::DesignationRead->middleware(), Permission::DesignationCreate->middleware()]);
        Route::post('toggleStatus', 'toggleStatus')->name('toggleStatus')->middleware([Permission::HrDesignationToggleStatus->middleware(), Permission::DesignationRead->middleware(), Permission::DesignationUpdate->middleware()]);
        Route::get('{designation}', 'view')->name('view')->whereUuid('designation')->middleware(Permission::HrDesignationView->middleware());
        Route::patch('{designation}', 'update')->name('update')->whereUuid('designation')->middleware([Permission::HrDesignationUpdate->middleware(), Permission::DesignationRead->middleware(), Permission::DesignationUpdate->middleware()]);
        Route::delete('{designation}', 'destroy')->name('destroy')->whereUuid('designation')->middleware(Permission::HrDesignationDelete->middleware());
    });

    Route::controller(HeadquarterController::class)->prefix('headquarter')->name('headquarters.')->group(function () {
        Route::get('/', 'index')->name('index')->middleware(Permission::HrHeadquartersIndex->middleware());
        Route::post('store', 'store')->name('store')->middleware(Permission::HrHeadquartersStore->middleware());
        Route::delete('delete', 'destroy')->name('delete')->middleware(Permission::HrHeadquartersDelete->middleware());
        Route::post('employees', 'fetchFilledEmployees')->name('fetchFilledEmployees')->middleware(Permission::HrHeadquartersFetchFilledEmployees->middleware());
        Route::get('{headquarter}', 'view')->name('view')->whereUuid('headquarter')->middleware(Permission::HrHeadquartersView->middleware());
        Route::patch('{headquarter}', 'update')->name('update')->whereUuid('headquarter')->middleware(Permission::HrHeadquartersUpdate->middleware());
    });
});
