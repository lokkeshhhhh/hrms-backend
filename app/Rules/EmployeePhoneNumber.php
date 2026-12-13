<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberUtil;

final class EmployeePhoneNumber implements DataAwareRule, ValidationRule
{
    private array $data = [];

    public function __construct(private readonly ?string $countryField = null) {}

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public static function normalizeCountryCode(mixed $value): mixed
    {
        return is_int($value) || (is_string($value) && preg_match('/^[1-9][0-9]{0,2}$/D', $value))
            ? '+'.$value : $value;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $field = $this->countryField ?? Str::beforeLast($attribute, '.').'.country_code';
        $country = data_get($this->data, $field);
        if (! is_string($country) || ! preg_match('/^\+[1-9][0-9]{0,2}$/D', $country)) {
            return;
        }
        if (! is_string($value) || ! ctype_digit($value) || strlen($country.$value) > 16) {
            $fail('The :attribute must be a valid national phone number.');

            return;
        }

        $phones = PhoneNumberUtil::getInstance();
        try {
            $phone = $phones->parse($country.$value, null);
            if ($phone->getCountryCode() === (int) substr($country, 1) && $phones->isValidNumber($phone)) {
                return;
            }
        } catch (NumberParseException) {
            // The calling code and national number do not form a recognized number.
        }

        $fail('The :attribute is invalid for the selected calling code.');
    }
}
