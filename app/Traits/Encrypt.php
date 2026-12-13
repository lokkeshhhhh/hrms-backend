<?php

namespace App\Traits;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

trait Encrypt
{
    private function encrypt(string $uuid, ?string $version): string
    {
        $token = Crypt::encryptString('employee-onboarding:'.$uuid.($version === null ? '' : ':'.$version));

        return rtrim(strtr($token, '+/', '-_'), '=');
    }

    private function decrypt(string $token): ?array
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

        [$id, $version] = array_pad(explode(':', $key, 2), 2, null);
        if ((! Str::isUuid($id) && ! preg_match('/^[1-9][0-9]*$/D', $id)) || ($version !== null && ! Str::isUuid($version))) {
            return null;
        }

        return [Str::isUuid($id) ? $id : (int) $id, $version];
    }
}
