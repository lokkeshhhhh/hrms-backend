<?php

namespace App\Http\Requests\Employee\Document;

use App\Rules\Recaptcha;
use App\Services\Employee\DocumentService;
use App\Services\Employee\DocumentUploadPolicy;
use Illuminate\Foundation\Http\FormRequest;

final class OnboardingSubmissionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $references = $this->input('references');
        if (! is_array($references) || ! is_array($references['name'] ?? null)) {
            return;
        }

        // The onboarding form submits one array per field. Validate complete reference objects.
        $records = [];
        foreach ($references['name'] as $index => $name) {
            $record = ['name' => $name];
            foreach (['email', 'designation', 'organization', 'phone', 'country_code'] as $field) {
                $record[$field] = $references[$field][$index] ?? null;
            }
            if (array_filter($record, fn ($value) => $value !== null && $value !== '') !== []) {
                $records[] = $record;
            }
        }
        $this->merge(['references' => $records]);
    }

    public function rules(DocumentService $documents): array
    {
        $rules = [
            'id' => 'required|string|max:1024',
            'g-recaptcha-response' => ['bail', 'required', 'string', 'max:4096', new Recaptcha],
            'references' => 'sometimes|nullable|array|list|max:20',
            'references.*' => 'required|array:name,email,designation,organization,phone,country_code',
            'references.*.name' => 'required|string|max:191',
            'references.*.email' => 'required|email|max:191',
            'references.*.designation' => 'required|string|max:191',
            'references.*.organization' => 'required|string|max:191',
            'references.*.phone' => 'nullable|regex:/^[0-9+() .-]{1,30}$/',
            'references.*.country_code' => 'nullable|regex:/^\+?[0-9]{1,5}$/',
        ];

        $token = $this->input('id');
        if (! is_string($token) || $token === '' || strlen($token) > 1024) {
            return $rules;
        }

        $employee = $documents->employeeForToken($token);
        $documents->assertUploadOpen($employee);
        $requests = $documents->requestedUploads($employee);
        $keys = $requests->modelKeys();
        $allowedRequests = $keys === [] ? 'prohibited' : 'sometimes|array:'.implode(',', $keys);
        $rules['documents'] = $allowedRequests;
        $rules['document_metadata'] = $allowedRequests;
        foreach ($requests as $request) {
            $legacyKey = $documents->legacyCandidateField($request);
            $canonicalKey = 'documents.'.$request->id;
            $metadata = 'document_metadata.'.$request->id;
            $key = $this->has($legacyKey) && ! $this->has($canonicalKey) ? $legacyKey : $canonicalKey;
            if ($this->has($legacyKey) && $this->has($canonicalKey)) {
                $rules[$legacyKey] = 'prohibited';
            }
            $rules += DocumentUploadPolicy::rules(
                $request->documentType,
                $key,
                $metadata,
                $request->documentType->is_mandatory,
                $this->filled($metadata.'.issue_date'),
            );
        }

        return $rules;
    }
}
