<?php

namespace App\Http\Requests;

use App\Enums\Gender;
use App\Enums\MemberStatus;
use App\Enums\PrivacyLevel;
use App\Support\PartialDate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Nền chung cho tạo/sửa thành viên. Quản trị nhập tất cả; thành viên tự sửa hồ sơ mình chỉ được một số trường.
 */
abstract class MemberRequest extends FormRequest
{
    /** Trường thành viên được tự sửa ở hồ sơ của chính mình. */
    public const SELF_FIELDS = [
        'display_name', 'hometown', 'address', 'phone', 'email', 'biography', 'privacy_level', 'avatar',
    ];

    protected function isFullEdit(): bool
    {
        return $this->user()->can('member.manage');
    }

    public function rules(): array
    {
        $rules = [
            'display_name' => ['nullable', 'string', 'max:80'],
            'hometown' => ['nullable', 'string', 'max:160'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'regex:/^[0-9+\-\s().]{6,20}$/'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'biography' => ['nullable', 'string', 'max:5000'],
            'privacy_level' => ['required', Rule::enum(PrivacyLevel::class)],
            'avatar' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
            'remove_avatar' => ['nullable', 'boolean'],
        ];

        if (! $this->isFullEdit()) {
            return $rules;
        }

        return $rules + [
            'full_name' => ['required', 'string', 'max:120'],
            'title' => ['nullable', 'string', 'max:100'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'generation' => ['nullable', 'integer', 'between:1,99'],
            'status' => ['required', Rule::enum(MemberStatus::class)],
            'is_in_law' => ['nullable', 'boolean'],
            'burial_place' => ['nullable', 'string', 'max:160'],
            'birth_day' => ['nullable', 'integer', 'between:1,31'],
            'birth_month' => ['nullable', 'integer', 'between:1,12'],
            'birth_year' => ['nullable', 'integer'],
            'birth_lunar_day' => ['nullable', 'integer', 'between:1,30'],
            'birth_lunar_month' => ['nullable', 'integer', 'between:1,12'],
            'death_day' => ['nullable', 'integer', 'between:1,31'],
            'death_month' => ['nullable', 'integer', 'between:1,12'],
            'death_year' => ['nullable', 'integer'],
            'death_lunar_day' => ['nullable', 'integer', 'between:1,30'],
            'death_lunar_month' => ['nullable', 'integer', 'between:1,12'],
            'death_lunar_leap' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        if (! $this->isFullEdit()) {
            return;
        }

        $validator->after(function (Validator $v) {
            $birth = [$this->intOrNull('birth_day'), $this->intOrNull('birth_month'), $this->intOrNull('birth_year')];
            $death = [$this->intOrNull('death_day'), $this->intOrNull('death_month'), $this->intOrNull('death_year')];

            if ($error = PartialDate::validate(...$birth)) {
                $v->errors()->add('birth_year', 'Ngày sinh: '.$error);
            }
            if ($error = PartialDate::validate(...$death)) {
                $v->errors()->add('death_year', 'Ngày mất: '.$error);
            }

            $hasDeath = $death[2] || $this->filled('death_lunar_day') || $this->filled('death_lunar_month');
            if ($hasDeath && $this->input('status') !== MemberStatus::Deceased->value) {
                $v->errors()->add('status', 'Có thông tin ngày mất thì tình trạng phải là "Đã mất".');
            }
            if ($birth[2] && $death[2] && PartialDate::compare($death, $birth) < 0) {
                $v->errors()->add('death_year', 'Ngày mất không thể trước ngày sinh.');
            }
        });
    }

    /** Dữ liệu đã validate, chỉ gồm trường người dùng này được phép đổi. */
    public function memberData(): array
    {
        $data = $this->validated();
        unset($data['avatar'], $data['remove_avatar']);

        if (! $this->isFullEdit()) {
            return array_intersect_key($data, array_flip(self::SELF_FIELDS));
        }

        $data['is_in_law'] = $this->boolean('is_in_law');
        $data['death_lunar_leap'] = $this->boolean('death_lunar_leap');

        return $data;
    }

    private function intOrNull(string $key): ?int
    {
        return $this->filled($key) ? (int) $this->input($key) : null;
    }

    public function attributes(): array
    {
        return [
            'full_name' => 'họ và tên', 'title' => 'danh hiệu', 'display_name' => 'tên thường gọi', 'gender' => 'giới tính',
            'generation' => 'thế hệ', 'status' => 'tình trạng', 'hometown' => 'quê quán', 'address' => 'địa chỉ',
            'phone' => 'số điện thoại', 'email' => 'email', 'biography' => 'tiểu sử', 'avatar' => 'ảnh đại diện',
            'burial_place' => 'nơi an táng', 'privacy_level' => 'mức riêng tư',
        ];
    }

    public function messages(): array
    {
        return ['phone.regex' => 'Số điện thoại không hợp lệ.'];
    }
}
