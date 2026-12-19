<?php

namespace App\Http\Requests;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Ô "email" nhận email hoặc số điện thoại. */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    /** @return array<string, string> Cột và giá trị dùng để tìm tài khoản. */
    public function identifier(): array
    {
        $value = trim($this->string('email')->value());
        $phone = Phone::normalize($value);

        return $phone ? ['phone' => $phone] : ['email' => $value];
    }
}
