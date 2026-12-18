<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if (is_string($this->phone)) {
            $merge['phone'] = PhoneNumber::normalize($this->phone);
        }

        if ($this->has('email') && is_string($this->email)) {
            $trimmed = trim($this->email);
            $merge['email'] = $trimmed === '' ? null : strtolower($trimmed);
        }

        // Accept signin=true/false from either JSON body or query string.
        $rawSignin = $this->exists('signin') ? $this->input('signin') : $this->query('signin');
        if ($rawSignin !== null) {
            $parsed = filter_var($rawSignin, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            $merge['signin'] = $parsed === null ? $rawSignin : $parsed;
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        $isSignIn = $this->input('signin') === true;

        if ($isSignIn) {
            return [
                'signin' => ['required', 'boolean'],
                'phone' => ['required', 'string', 'regex:/^\+[1-9]\d{7,14}$/'],
            ];
        }

        // If user previously started signup but never verified OTP, let them retry cleanly.
        $existingUnverified = null;
        if ($this->input('signin') === false && is_string($this->input('phone'))) {
            $existingUnverified = User::query()
                ->where('phone', $this->input('phone'))
                ->where('is_verified', false)
                ->first();
        }

        $phoneRule = Rule::unique('users_information_table', 'phone')->ignore($existingUnverified?->id);
        $emailRule = Rule::unique('users_information_table', 'email')->ignore($existingUnverified?->id);

        return [
            'signin' => ['required', 'boolean'],
            'phone' => ['required', 'string', 'regex:/^\+[1-9]\d{7,14}$/', $phoneRule],
            'first_name' => ['required', 'string', 'min:2', 'max:80'],
            'last_name' => ['required', 'string', 'min:2', 'max:80'],
            'email' => ['nullable', 'email', 'max:150', $emailRule],
        ];
    }

    public function messages(): array
    {
        return [
            'signin.required' => 'Please specify signin=true (sign in) or signin=false (sign up).',
            'signin.boolean' => 'The signin field must be true or false.',
            'phone.regex' => 'Enter a valid phone number with country code (e.g. +919876543210).',
            'phone.unique' => 'This phone number is already registered. Please sign in instead.',
            'email.unique' => 'This email address is already registered.',
        ];
    }
}
