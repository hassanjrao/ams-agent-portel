<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * AMS corrects an agency's details. Same limits as the sign-up form.
 */
class AgencyRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'contact_person' => ['required', 'string', 'max:150'],
            // Pakistani mobile or landline, with or without +92 / spaces / dashes.
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9][0-9 \-]{6,20}$/'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['phone.regex' => 'Enter a phone number with digits only, e.g. 0300 1234567.'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'agency name'];
    }
}
