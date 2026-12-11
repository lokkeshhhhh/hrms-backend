<?php

namespace App\Traits;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

trait Encrypt
{
    private function encrypt(int|string $id): string
    {
        $token = Crypt::encryptString('employee-onboarding:'.$id);

        return rtrim(strtr($token, '+/', '-_'), '=');
    }

    private function decrypt(string $token): ?int
    {
        try {
            $value = Crypt::decryptString(strtr($token, '-_', '+/'));
        } catch (DecryptException) {
            return null;
        }

        return preg_match('/^employee-onboarding:([1-9][0-9]*)$/D', $value, $matches)
            ? (int) $matches[1]
            : null;
    }
}
