<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Hash;

class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('profile_design'))) {
            $decoded = json_decode($this->input('profile_design'), true);
            $this->merge(['profile_design' => is_array($decoded) ? $decoded : null]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'first_name' => ['required', 'string', 'max:50'],
            'last_name' => ['required', 'string', 'max:50'],
            'nickname' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'phone' => [
                'nullable',
                'string',
                'max:12',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'avatar' => ['nullable', 'image', 'max:8192'],
            'cover' => ['nullable', 'image', 'max:8192'],
            'remove_avatar' => ['nullable', 'boolean'],
            'remove_cover' => ['nullable', 'boolean'],
            'profile_description' => ['nullable', 'string', 'max:1000'],
            'location' => ['nullable', 'string', 'max:255'],
            'location_visible' => ['nullable', 'boolean'],
            'hobbies' => ['nullable', 'string', 'max:1000'],
            'extra_info' => ['nullable', 'string', 'max:1000'],
            'quote' => ['nullable', 'string', 'max:500'],
            'profile_design' => ['nullable', 'array'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
        ];

        if (strtolower((string) $this->input('email')) !== strtolower((string) $this->user()->email)) {
            $rules['current_password'] = [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! Hash::check((string) $value, $this->user()->password)) {
                        $fail('Pašreizējā parole nav pareiza.');
                    }
                },
            ];
        }

        return $rules;
    }
}
