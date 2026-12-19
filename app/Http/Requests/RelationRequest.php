<?php

namespace App\Http\Requests;

use App\Models\Member;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Nền chung cho các thao tác quan hệ: chỉ quản trị; người được chọn truyền bằng uuid. */
abstract class RelationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('member.manage');
    }

    protected function memberUuidRule(): array
    {
        return ['string', 'uuid', Rule::exists('members', 'uuid')->whereNull('deleted_at')];
    }

    protected function findMember(?string $uuid): ?Member
    {
        return $uuid ? Member::query()->where('uuid', $uuid)->first() : null;
    }

    public function attributes(): array
    {
        return [
            'spouse_uuid' => 'người được chọn', 'child_uuid' => 'người được chọn', 'father_uuid' => 'cha', 'mother_uuid' => 'mẹ',
            'new_full_name' => 'họ và tên', 'new_birth_year' => 'năm sinh', 'start_year' => 'năm bắt đầu', 'end_year' => 'năm kết thúc',
        ];
    }
}
