<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AvatarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['avatar' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:5120']];
    }

    public function messages(): array
    {
        return [
            'avatar.required' => 'Hãy chọn một ảnh.',
            'avatar.mimes' => 'Chỉ nhận ảnh JPG hoặc PNG.',
            'avatar.max' => 'Ảnh tối đa 5MB.',
            'avatar.uploaded' => 'Không tải được ảnh (tối đa 5MB).',
        ];
    }
}
