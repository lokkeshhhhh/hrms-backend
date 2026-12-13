<?php

namespace App\Traits;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

trait Encrypt
{
    private function encrypt(string $uuid): string
    {
        $token = Crypt::encryptString('employee-onboarding:'.$uuid);

        return rtrim(strtr($token, '+/', '-_'), '=');
    }

    private function decrypt(string $token): int|string|null
    {
        try {
            $value = Crypt::decryptString(strtr($token, '-_', '+/'));
        } catch (DecryptException) {
            return null;
        }

        $key = Str::after($value, 'employee-onboarding:');
        if ($key === $value) {
            return null;
        }

        return Str::isUuid($key) ? $key : (preg_match('/^[1-9][0-9]*$/D', $key) ? (int) $key : null);
    }
}
