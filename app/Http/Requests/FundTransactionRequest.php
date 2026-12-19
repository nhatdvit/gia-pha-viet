<?php

namespace App\Http\Requests;

use App\Enums\FundType;
use App\Models\FundCategory;
use App\Models\Member;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class FundTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('fund.manage');
    }

    /** "1.250.000", "1,250,000 đ" → 1250000 (chỉ lấy chữ số). */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('amount'))) {
            $digits = preg_replace('/[.,\s₫đ]|vnd/iu', '', $this->input('amount'));
            $this->merge(['amount' => $digits]);
        }
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(FundType::class)],
            'category_id' => ['required', 'integer', Rule::exists('fund_categories', 'id')->where('is_active', true)],
            'amount' => ['required', 'integer', 'between:1,1000000000000'],
            'occurred_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:today'],
            'description' => ['nullable', 'string', 'max:255'],
            'counterparty_name' => ['nullable', 'string', 'max:120'],
            'member_uuid' => ['nullable', 'uuid', Rule::exists('members', 'uuid')->whereNull('deleted_at')],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->hasAny(['type', 'category_id'])) {
                return;
            }
            if (FundCategory::whereKey($this->input('category_id'))->first()?->type->value !== $this->input('type')) {
                $v->errors()->add('category_id', 'Danh mục không đúng loại thu/chi đã chọn.');
            }
        });
    }

    public function attributes(): array
    {
        return [
            'type' => 'loại', 'category_id' => 'danh mục', 'amount' => 'số tiền', 'occurred_on' => 'ngày phát sinh',
            'description' => 'nội dung', 'counterparty_name' => 'người nộp/nhận', 'member_uuid' => 'thành viên',
        ];
    }

    public function payload(): array
    {
        $data = $this->validated();
        $data['member_id'] = ! empty($data['member_uuid']) ? Member::where('uuid', $data['member_uuid'])->value('id') : null;
        unset($data['member_uuid']);

        return array_map(fn ($v) => $v === '' ? null : $v, $data);
    }
}
