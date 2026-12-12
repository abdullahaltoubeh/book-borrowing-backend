<?php

namespace Tests\Feature\Api;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const PASSWORD = 'Secret123';

    public function test_borrower_registers_with_mobile_number_and_receives_a_token(): void
    {
        $response = $this->postJson(route('v1.auth.register'), [
            'name' => 'Sami',
            'phone' => '0991 234 567',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.phone', '+963991234567')
            ->assertJsonPath('data.user.role.value', 'borrower')
            ->assertJsonMissingPath('data.user.password');

        $this->assertDatabaseHas('users', ['phone' => '+963991234567', 'role' => 'borrower']);
        $this->assertNotEmpty($response->json('data.token'));
    }

    public function test_registration_cannot_create_an_admin(): void
    {
        $this->postJson(route('v1.auth.register'), [
            'name' => 'Sneaky',
            'phone' => '0991234567',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'role' => 'admin',
        ])->assertCreated()->assertJsonPath('data.user.role.value', 'borrower');

        $this->assertSame(UserRole::Borrower, User::sole()->role);
    }

    public function test_the_same_number_cannot_register_twice_in_another_notation(): void
    {
        User::factory()->create(['phone' => '+963991234567']);

        $this->withHeader('Accept-Language', 'en')
            ->postJson(route('v1.auth.register'), [
                'name' => 'Sami',
                'phone' => '00963991234567',
                'password' => self::PASSWORD,
                'password_confirmation' => self::PASSWORD,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonValidationErrors(['phone' => 'The mobile number has already been taken.']);
    }

    #[TestWith(['12345'])]
    #[TestWith(['0891234567'])]
    #[TestWith(['+96399123456'])]
    public function test_invalid_mobile_numbers_are_rejected_with_an_arabic_message(string $phone): void
    {
        $this->withHeader('Accept-Language', 'ar')
            ->postJson(route('v1.auth.register'), [
                'name' => 'Sami',
                'phone' => $phone,
                'password' => self::PASSWORD,
                'password_confirmation' => self::PASSWORD,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'البيانات المدخلة غير صالحة.')
            ->assertJsonValidationErrors(['phone' => 'حقل رقم الموبايل يجب أن يكون رقم موبايل سوري صحيح (مثال: 0991234567).']);
    }

    public function test_registration_requires_all_fields(): void
    {
        $this->postJson(route('v1.auth.register'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'phone', 'password']);
    }

    public function test_weak_or_unconfirmed_password_is_rejected(): void
    {
        $this->postJson(route('v1.auth.register'), [
            'name' => 'Sami',
            'phone' => '0991234567',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);
    }

    public function test_user_logs_in_with_phone_and_password_in_any_notation(): void
    {
        User::factory()->create(['phone' => '+963991234567', 'password' => self::PASSWORD]);

        $this->postJson(route('v1.auth.login'), [
            'phone' => '0991234567',
            'password' => self::PASSWORD,
            'device_name' => 'pixel-8',
        ])
            ->assertOk()
            ->assertJsonPath('data.user.phone', '+963991234567');

        $this->assertDatabaseHas('personal_access_tokens', ['name' => 'pixel-8']);
    }

    public function test_admin_logs_in_through_the_same_endpoint_and_sees_their_role(): void
    {
        User::factory()->admin()->create(['phone' => '+963999999999', 'password' => self::PASSWORD]);

        $this->postJson(route('v1.auth.login'), ['phone' => '0999999999', 'password' => self::PASSWORD])
            ->assertOk()
            ->assertJsonPath('data.user.role.value', 'admin');
    }

    public function test_wrong_password_is_rejected_without_revealing_which_field_was_wrong(): void
    {
        User::factory()->create(['phone' => '+963991234567', 'password' => self::PASSWORD]);

        $this->withHeader('Accept-Language', 'en')
            ->postJson(route('v1.auth.login'), ['phone' => '0991234567', 'password' => 'Wrong1234'])
            ->assertUnauthorized()
            ->assertJsonPath('code', 'INVALID_CREDENTIALS')
            ->assertJsonPath('message', 'The phone number or password is incorrect.');
    }

    public function test_login_is_rate_limited_per_phone_number(): void
    {
        User::factory()->create(['phone' => '+963991234567', 'password' => self::PASSWORD]);

        foreach (range(1, 5) as $attempt) {
            $this->postJson(route('v1.auth.login'), ['phone' => '0991234567', 'password' => 'Wrong1234'])
                ->assertUnauthorized();
        }

        $this->postJson(route('v1.auth.login'), ['phone' => '0991234567', 'password' => self::PASSWORD])
            ->assertTooManyRequests()
            ->assertJsonPath('code', 'TOO_MANY_REQUESTS');
    }

    public function test_logout_revokes_only_the_current_token(): void
    {
        $user = User::factory()->create();
        $phoneToken = $user->createToken('phone')->plainTextToken;
        $user->createToken('tablet');

        $this->withToken($phoneToken)->postJson(route('v1.auth.logout'))->assertOk();

        $this->assertSame(['tablet'], PersonalAccessToken::pluck('name')->all());
    }

    public function test_a_revoked_token_can_no_longer_access_the_api(): void
    {
        $token = User::factory()->create()->createToken('phone')->plainTextToken;

        $this->withToken($token)->postJson(route('v1.auth.logout'))->assertOk();
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson(route('v1.profile.show'))->assertUnauthorized();
    }

    public function test_protected_endpoints_require_a_token(): void
    {
        $this->withHeader('Accept-Language', 'en')
            ->getJson(route('v1.books.index'))
            ->assertUnauthorized()
            ->assertExactJson([
                'success' => false,
                'message' => 'You must be logged in.',
                'errors' => [],
                'code' => 'UNAUTHENTICATED',
            ]);
    }
}
