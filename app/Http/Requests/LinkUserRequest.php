<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LinkUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('link', $this->route('member'));
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->whereNull('member_id')],
        ];
    }

    public function messages(): array
    {
        return ['user_id.exists' => 'Tài khoản không tồn tại hoặc đã liên kết với hồ sơ khác.'];
    }
}
