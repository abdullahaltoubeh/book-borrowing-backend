<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        ['user' => $user, 'token' => $token] = $this->auth->register($request->validated());

        return ApiResponse::success(
            $this->tokenPayload($request, $user, $token),
            __('messages.auth.registered'),
            201,
        );
    }

    public function login(LoginRequest $request): JsonResponse
    {
        ['user' => $user, 'token' => $token] = $this->auth->login(
            $request->validated('phone'),
            $request->validated('password'),
            $request->validated('device_name'),
        );

        return ApiResponse::success($this->tokenPayload($request, $user, $token), __('messages.auth.logged_in'));
    }

    public function logout(Request $request): JsonResponse
    {
        $this->auth->logout($request->user());

        return ApiResponse::success(null, __('messages.auth.logged_out'));
    }

    /**
     * @return array{token: string, token_type: string, user: array<string, mixed>}
     */
    private function tokenPayload(Request $request, mixed $user, string $token): array
    {
        return [
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => UserResource::make($user)->resolve($request),
        ];
    }
}
