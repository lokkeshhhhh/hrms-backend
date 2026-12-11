<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Recaptcha implements Rule
{
    /**
     * Determine if the validation rule passes.

     *

     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        try {
            $response = Http::get('https://www.google.com/recaptcha/api/siteverify', [

                'secret' => config('variable.recaptcha_secretkey'),

                'response' => $value,
            ]);

            return $response->json()['success'];
        } catch (\Exception $e) {
            Log::error($e);

            return false;
        }
    }

    /**
     * Get the validation error message.

     *

     * @return string
     */
    public function message()
    {
        return 'The recaptcha is required.';
    }
}
