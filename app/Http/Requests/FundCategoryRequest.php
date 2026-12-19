<?php

namespace App\Http\Requests;

use App\Enums\FundType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FundCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('fund.manage');
    }

    public function rules(): array
    {
        $category = $this->route('category');
        $type = $category ? $category->type->value : $this->input('type');

        return [
            // Loại thu/chi chỉ chọn khi tạo; không đổi sau đó để không làm lệch phiếu cũ.
            'type' => [$category ? 'prohibited' : 'required', Rule::enum(FundType::class)],
            'name' => ['required', 'string', 'max:100', Rule::unique('fund_categories', 'name')->where('type', $type)->ignore($category?->id)],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim(preg_replace('/\s+/u', ' ', $this->input('name')))]);
        }
    }

    public function attributes(): array
    {
        return ['type' => 'loại', 'name' => 'tên danh mục'];
    }

    public function messages(): array
    {
        return ['name.unique' => 'Đã có danh mục cùng tên trong loại này.', 'type.prohibited' => 'Không thể đổi loại thu/chi của danh mục.'];
    }
}
