<?php

namespace App\Http\Controllers\Api\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\TokenLoginRequest;
use App\Http\Resources\UserResource;
use App\Services\Users\AuthenticationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class AuthenticationController extends Controller
{
    public function __construct(private readonly AuthenticationService $authentication) {}

    /**
     * Checks the password and HRMS access eligibility before issuing a one-day API token.
     */
    public function login(TokenLoginRequest $request): JsonResponse
    {
        $auth = $this->authentication->issueToken(
            $request->validated('email'),
            $request->validated('password'),
            $request->validated('device_name', 'HRMS API'),
        );

        return response()->json([
            'token' => $auth['token'],
            'token_type' => 'Bearer',
            'user' => UserResource::make($auth['user']),
        ]);
    }

    /**
     * Returns the API profile for the authenticated user.
     */
    public function me(Request $request): UserResource
    {
        return UserResource::make($request->user());
    }

    /**
     * Revokes the API token used for the current request.
     */
    public function logout(Request $request): Response
    {
        $this->authentication->revokeToken($request->user());

        return response()->noContent();
    }
}
