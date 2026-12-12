<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_user_sees_their_profile(): void
    {
        $user = $this->actingAsBorrower();

        $this->getJson(route('v1.profile.show'))
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.phone', $user->phone)
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');
    }

    public function test_user_updates_name_address_city_and_language(): void
    {
        $user = $this->actingAsBorrower();

        $this->putJson(route('v1.profile.update'), [
            'name' => 'New Name',
            'address' => 'Mezzeh',
            'city' => 'Damascus',
            'locale' => 'en',
        ])->assertOk()->assertJsonPath('data.name', 'New Name');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'New Name', 'address' => 'Mezzeh', 'locale' => 'en']);
    }

    public function test_phone_and_role_cannot_be_changed_through_the_profile(): void
    {
        $user = $this->actingAsBorrower();

        $this->putJson(route('v1.profile.update'), ['phone' => '+963900000000', 'role' => 'admin'])->assertOk();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'phone' => $user->phone, 'role' => 'borrower']);
    }

    public function test_unsupported_language_is_rejected(): void
    {
        $this->actingAsBorrower();

        $this->putJson(route('v1.profile.update'), ['locale' => 'fr'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['locale']);
    }

    public function test_password_change_requires_the_current_password(): void
    {
        $this->actingAsBorrower(User::factory()->create(['password' => 'OldPass123']));

        $this->putJson(route('v1.profile.password'), [
            'current_password' => 'Wrong1234',
            'password' => 'NewPass123',
            'password_confirmation' => 'NewPass123',
        ])->assertUnprocessable()->assertJsonValidationErrors(['current_password']);
    }

    public function test_password_change_signs_out_other_devices(): void
    {
        $user = User::factory()->create(['password' => 'OldPass123']);
        $current = $user->createToken('current')->plainTextToken;
        $user->createToken('other-device');

        $this->withToken($current)->putJson(route('v1.profile.password'), [
            'current_password' => 'OldPass123',
            'password' => 'NewPass123',
            'password_confirmation' => 'NewPass123',
        ])->assertOk();

        $this->assertTrue(Hash::check('NewPass123', $user->fresh()->password));
        $this->assertSame(['current'], PersonalAccessToken::pluck('name')->all());
    }
}
