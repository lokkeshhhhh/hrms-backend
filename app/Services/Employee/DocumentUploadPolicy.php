<?php

namespace App\Services\Employee;

use App\Models\EmployeeDocumentType;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

final class DocumentUploadPolicy
{
    public const FILE_TYPES = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'heic', 'tif', 'tiff', 'doc', 'docx', 'xls', 'xlsx'];

    /**
     * Builds upload validation from the document type's allowed formats, size, and required metadata.
     */
    public static function rules(
        EmployeeDocumentType $type,
        string $file = 'document',
        string $metadata = 'metadata',
        bool $required = true,
        bool $hasIssueDate = false,
    ): array {
        $extensions = implode(',', $type->allowed_file_types);
        $rules = [
            $file => [$required ? 'required' : "required_with:$metadata", 'file', "mimes:$extensions", "max:{$type->max_file_size_kb}"],
            $metadata => ['sometimes', 'array:document_number,issue_date,expiry_date,issuing_authority'],
            "$metadata.document_number" => self::metadataRules($type->requires_document_number, $file, 'string', 'max:191'),
            "$metadata.issue_date" => self::metadataRules($type->requires_issue_date, $file, 'date_format:Y-m-d'),
            "$metadata.expiry_date" => self::metadataRules($type->requires_expiry_date, $file, 'date_format:Y-m-d'),
            "$metadata.issuing_authority" => self::metadataRules($type->requires_issuing_authority, $file, 'string', 'max:191'),
        ];

        if ($hasIssueDate || $type->requires_issue_date) {
            $rules["$metadata.expiry_date"][] = "after_or_equal:$metadata.issue_date";
        }

        return $rules;
    }

    /**
     * Applies current document policy again when the service writes a submission.
     */
    public static function validate(EmployeeDocumentType $type, UploadedFile $file, array $metadata): array
    {
        // Check the current policy again once the request is locked for submission.
        $data = Validator::make(
            ['document' => $file, 'metadata' => $metadata],
            self::rules($type, hasIssueDate: isset($metadata['issue_date'])),
        )->validate();

        return $data['metadata'] ?? [];
    }

    /**
     * Requires a metadata field alongside the upload only when the document policy calls for it.
     */
    private static function metadataRules(?bool $required, string $file, string ...$rules): array
    {
        return [$required ? "required_with:$file" : 'nullable', ...$rules];
    }
}
