<?php

namespace App\Services\Users;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

final class AuthenticationService
{
    /**
     * Checks the password and HRMS access eligibility before issuing a one-day API token.
     */
    public function issueToken(string $email, string $password, string $deviceName): array
    {
        $user = User::query()->whereRaw('LOWER(email) = ?', [strtolower($email)])->first();
        if (! $user || ! Hash::check($password, $user->password) || ! $user->canAccessHrms()) {
            throw ValidationException::withMessages(['email' => ['The supplied credentials are invalid.']]);
        }

        return [
            'user' => $user,
            'token' => Str::after($user->createToken($deviceName, expiresAt: now()->addDay())->plainTextToken, '|'),
        ];
    }

    /**
     * Revokes the API token used for the current request.
     */
    public function revokeToken(User $user): void
    {
        $token = $user->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }
    }
}
