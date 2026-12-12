<?php

namespace App\Http\Requests\Employee\Document;

use App\Services\Employee\DocumentService;
use Illuminate\Foundation\Http\FormRequest;

final class ReplaceDocumentRequest extends FormRequest
{
    public function rules(DocumentService $documents): array
    {
        $rules = ['id' => 'required|integer|min:1'];
        $id = filter_var($this->input('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id !== false) {
            $key = $documents->uploadField($documents->find($id));
            $rules[str_replace('.', '\\.', $key)] = 'required|file|mimes:pdf|max:2048';
        }

        return $rules;
    }
}
