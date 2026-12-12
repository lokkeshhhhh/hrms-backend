<?php

namespace App\Http\Requests\Employee\Letter;

use Illuminate\Foundation\Http\FormRequest;

final class OfferLetterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id' => 'required|integer|min:1',
            'offer_letter_date' => 'required|date',
            'internship_duration_months' => 'nullable|integer|min:1',
        ];
    }
}
