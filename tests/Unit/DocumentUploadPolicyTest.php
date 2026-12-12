<?php

namespace Tests\Unit;

use App\Models\EmployeeDocumentType;
use App\Services\Employee\DocumentUploadPolicy;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class DocumentUploadPolicyTest extends TestCase
{
    public function test_optional_request_requires_its_document_details_only_when_uploading(): void
    {
        $type = new EmployeeDocumentType([
            'allowed_file_types' => ['pdf'],
            'max_file_size_kb' => 50,
            'requires_document_number' => true,
            'requires_issue_date' => true,
            'requires_expiry_date' => true,
            'requires_issuing_authority' => true,
        ]);
        $rules = DocumentUploadPolicy::rules($type, 'documents.42', 'document_metadata.42', required: false);
        $file = UploadedFile::fake()->create('passport.pdf', 20, 'application/pdf');

        $this->assertTrue(Validator::make([], $rules)->passes());

        $invalid = Validator::make(['documents' => [42 => $file]], $rules);
        $this->assertSame([
            'document_metadata.42.document_number',
            'document_metadata.42.issue_date',
            'document_metadata.42.expiry_date',
            'document_metadata.42.issuing_authority',
        ], $invalid->errors()->keys());

        $details = [
            'document_number' => '000123',
            'issue_date' => '2026-01-01',
            'expiry_date' => '2025-01-01',
            'issuing_authority' => 'Example Authority',
        ];
        $invalid = Validator::make(['documents' => [42 => $file], 'document_metadata' => [42 => $details]], $rules);
        $this->assertSame(['document_metadata.42.expiry_date'], $invalid->errors()->keys());

        $details['expiry_date'] = '2036-01-01';
        $this->assertTrue(Validator::make(['documents' => [42 => $file], 'document_metadata' => [42 => $details]], $rules)->passes());
    }

    public function test_document_policy_checks_detected_mime_type_and_size(): void
    {
        $type = new EmployeeDocumentType(['allowed_file_types' => ['pdf'], 'max_file_size_kb' => 20]);
        $rules = DocumentUploadPolicy::rules($type);

        $this->assertFalse(Validator::make(['document' => UploadedFile::fake()->create('attachment.pdf', 10, 'image/png')], $rules)->passes());
        $this->assertFalse(Validator::make(['document' => UploadedFile::fake()->create('attachment.pdf', 21, 'application/pdf')], $rules)->passes());
        $this->assertTrue(Validator::make(['document' => UploadedFile::fake()->create('attachment.pdf', 20, 'application/pdf')], $rules)->passes());
        $this->assertFalse(Validator::make(['document' => [UploadedFile::fake()->create('attachment.pdf', 10, 'application/pdf')]], $rules)->passes());
    }
}
