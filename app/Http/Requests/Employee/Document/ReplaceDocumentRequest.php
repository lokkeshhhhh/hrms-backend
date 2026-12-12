<?php

namespace App\Http\Requests\Employee\Document;

use App\Services\Employee\DocumentService;
use App\Services\Employee\DocumentUploadPolicy;
use Illuminate\Foundation\Http\FormRequest;

final class ReplaceDocumentRequest extends FormRequest
{
    public function rules(DocumentService $documents): array
    {
        $rules = ['id' => 'required|integer|min:1', 'submission_id' => 'sometimes|integer|min:1'];
        $id = filter_var($this->input('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            return $rules;
        }

        $request = $documents->findRequest($id);
        $legacyKey = $documents->uploadField($request);
        // Control fields remain available even if a custom document uses the same name.
        $usesLegacyKey = ! in_array($legacyKey, ['id', 'submission_id', 'metadata', 'document'], true);
        $fileKey = $usesLegacyKey && $this->has($legacyKey) ? $legacyKey : 'document';
        if ($fileKey !== 'document') {
            $rules['document'] = 'prohibited';
        }

        return $rules + DocumentUploadPolicy::rules($request->documentType, $fileKey, hasIssueDate: $this->filled('metadata.issue_date'));
    }
}
