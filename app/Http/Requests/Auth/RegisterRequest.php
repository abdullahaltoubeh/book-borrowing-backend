<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\NormalizesPhone;
use App\Rules\SyrianMobileNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    use NormalizesPhone;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', new SyrianMobileNumber, Rule::unique('users', 'phone')],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
            'locale' => ['sometimes', 'string', Rule::in(config('library.supported_locales'))],
            'device_name' => ['sometimes', 'string', 'max:100'],
        ];
    }
}
