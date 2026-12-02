<?php

namespace App\Http\Requests\Onboarding;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class OnboardingRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'organization_name' => ['required', 'string', 'max:255'],
            'contact_phone' => ['required', 'string', 'regex:/^\+[1-9]\d{1,14}$/'],
            'country' => ['required', 'string', 'size:2'],
            'timezone' => ['required', 'string', 'timezone'],
            'company_size' => ['required', 'string', 'in:1-10,11-50,51-200,201-500,500+'],
            'use_case' => ['required', 'string', 'in:sales,support,reminders,research,other'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'contact_phone.regex' => 'Enter the phone number in E.164 format, for example +14155550123.',
        ];
    }
}
