<?php

namespace App\Enums\Employee;

enum EmployeeDocumentCategory: string
{
    case IdentityProof = 'identity_proof';
    case AddressProof = 'address_proof';
    case Educational = 'educational';
    case PreviousEmployment = 'previous_employment';
    case BankingAndFinancial = 'banking_and_financial';
    case LegalAndCompliance = 'legal_and_compliance';
    case Medical = 'medical';
    case ProfessionalCertifications = 'professional_certifications';
    case Personal = 'personal';
    case Other = 'other';
}
