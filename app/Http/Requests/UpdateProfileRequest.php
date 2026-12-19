<?php

namespace App\Http\Requests;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($phone = Phone::normalize($this->input('phone'))) {
            $this->merge(['phone' => $phone]);
        }
    }

    public function rules(): array
    {
        $user = $this->user();
        // Số điện thoại là tên đăng nhập: đổi số phải xác nhận mật khẩu.
        $phoneChanged = $this->has('phone') && (string) $this->input('phone') !== (string) $user->phone;

        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['sometimes', 'nullable', Rule::requiredIf(! $user->email), 'string', 'regex:/^0\d{9}$/', Rule::unique('users', 'phone')->ignore($user->id)],
            'current_password' => $phoneChanged ? ['required', 'current_password'] : ['nullable'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Số điện thoại phải gồm 10 số, ví dụ 0912345678.',
            'phone.unique' => 'Số điện thoại này đã dùng cho tài khoản khác.',
            'phone.required' => 'Tài khoản không có email nên phải giữ số điện thoại.',
            'current_password.required' => 'Nhập mật khẩu hiện tại để đổi số điện thoại.',
        ];
    }
}
