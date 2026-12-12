<?php

namespace App\Http\Requests\Employee\Document;

use Illuminate\Foundation\Http\FormRequest;

final class DocumentTypeStatusRequest extends FormRequest
{
    public function rules(): array
    {
        return ['status' => 'required|boolean'];
    }
}
