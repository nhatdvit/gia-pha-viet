<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InviteUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('user.manage');
    }

    /** Ô "email" nhận email hoặc số điện thoại. */
    protected function prepareForValidation(): void
    {
        if ($phone = Phone::normalize($this->input('email'))) {
            $this->merge(['email' => $phone]);
        }
    }

    public function rules(): array
    {
        return [
            'email' => Phone::normalize($this->input('email'))
                ? ['required', Rule::unique('users', 'phone')]
                : ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::enum(UserRole::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Email hoặc số điện thoại này đã có tài khoản.',
            'email.email' => 'Nhập email hoặc số điện thoại 10 số hợp lệ.',
        ];
    }
}
