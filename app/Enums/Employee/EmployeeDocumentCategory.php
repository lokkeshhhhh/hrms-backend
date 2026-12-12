<?php

namespace App\Enums\Employee;

use Illuminate\Support\Str;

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

    public function label(): string
    {
        return match ($this) {
            self::BankingAndFinancial => 'Banking & Financial',
            self::LegalAndCompliance => 'Legal & Compliance',
            default => Str::headline($this->value),
        };
    }
}
