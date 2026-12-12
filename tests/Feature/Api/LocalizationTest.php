<?php

namespace Tests\Feature\Api;

use App\Models\Order;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[TestWith(['ar', 'يجب تسجيل الدخول أولاً.'])]
    #[TestWith(['en', 'You must be logged in.'])]
    #[TestWith(['en-US,en;q=0.9', 'You must be logged in.'])]
    #[TestWith(['ar-SY', 'يجب تسجيل الدخول أولاً.'])]
    public function test_client_chooses_the_response_language(string $header, string $message): void
    {
        $this->withHeader('Accept-Language', $header)
            ->getJson(route('v1.profile.show'))
            ->assertJsonPath('message', $message)
            ->assertHeader('Content-Language', str_starts_with($header, 'ar') ? 'ar' : 'en');
    }

    public function test_arabic_is_the_default_and_unsupported_languages_fall_back_to_it(): void
    {
        // The test client sends "Accept-Language: en-us" by default; blank it to simulate no preference.
        $this->withHeader('Accept-Language', '')
            ->getJson(route('v1.profile.show'))
            ->assertJsonPath('message', 'يجب تسجيل الدخول أولاً.');

        $this->withHeader('Accept-Language', 'fr')
            ->getJson(route('v1.profile.show'))
            ->assertHeader('Content-Language', 'ar');
    }

    public function test_validation_messages_and_field_names_are_translated(): void
    {
        $this->withHeader('Accept-Language', 'en')
            ->postJson(route('v1.auth.register'), [])
            ->assertJsonValidationErrors(['phone' => 'The mobile number field is required.']);

        $this->withHeader('Accept-Language', 'ar')
            ->postJson(route('v1.auth.register'), [])
            ->assertJsonValidationErrors(['phone' => 'حقل رقم الموبايل مطلوب.']);
    }

    public function test_status_labels_follow_the_language_while_values_stay_stable(): void
    {
        $borrower = $this->actingAsBorrower();
        $order = Order::factory()->for($borrower)->sent()->create();

        $this->withHeader('Accept-Language', 'ar')
            ->getJson(route('v1.orders.show', $order))
            ->assertJsonPath('data.status', ['value' => 'sent', 'label' => 'تم الإرسال'])
            ->assertJsonPath('data.payment_status', ['value' => 'unpaid', 'label' => 'غير مدفوع']);

        $this->withHeader('Accept-Language', 'en')
            ->getJson(route('v1.orders.show', $order))
            ->assertJsonPath('data.status', ['value' => 'sent', 'label' => 'Sent'])
            ->assertJsonPath('data.payment_status', ['value' => 'unpaid', 'label' => 'Unpaid']);
    }
}
