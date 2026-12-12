<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Phone + password authentication with Sanctum personal access tokens.
 *
 * Phone verification (OTP) is deliberately not part of this flow; when added
 * it should live in its own service and set users.phone_verified_at.
 */
class AuthService
{
    private const DEFAULT_DEVICE = 'mobile';

    /**
     * Public registration always creates a borrower ("role" is not fillable).
     *
     * @param  array{name: string, phone: string, password: string, locale?: string, device_name?: string}  $data
     * @return array{user: User, token: string}
     */
    public function register(array $data): array
    {
        $user = User::create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'password' => $data['password'],
            'locale' => $data['locale'] ?? app()->getLocale(),
        ]);

        return ['user' => $user, 'token' => $this->issueToken($user, $data['device_name'] ?? null)];
    }

    /**
     * @return array{user: User, token: string}
     *
     * @throws BusinessException when the phone/password pair is wrong
     */
    public function login(string $phone, string $password, ?string $deviceName = null): array
    {
        $user = User::where('phone', $phone)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw new BusinessException(__('messages.auth.invalid_credentials'), 'INVALID_CREDENTIALS', 401);
        }

        return ['user' => $user, 'token' => $this->issueToken($user, $deviceName)];
    }

    /**
     * Revokes only the token used for the current request (other devices stay logged in).
     */
    public function logout(User $user): void
    {
        $this->currentPersonalToken($user)?->delete();
    }

    /**
     * Changes the password and signs out every other device.
     */
    public function changePassword(User $user, string $newPassword): void
    {
        $user->update(['password' => $newPassword]);

        $currentTokenId = $this->currentPersonalToken($user)?->getKey();

        $user->tokens()
            ->when($currentTokenId, fn ($query) => $query->whereKeyNot($currentTokenId))
            ->delete();
    }

    /**
     * Null when the request was not authenticated by a stored token
     * (e.g. Sanctum's TransientToken for first-party session requests).
     */
    private function currentPersonalToken(User $user): ?PersonalAccessToken
    {
        $token = $user->currentAccessToken();

        return $token instanceof PersonalAccessToken ? $token : null;
    }

    private function issueToken(User $user, ?string $deviceName): string
    {
        return $user->createToken($deviceName ?: self::DEFAULT_DEVICE)->plainTextToken;
    }
}
