<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FundReverseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('fund.manage');
    }

    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:5', 'max:200']];
    }

    public function attributes(): array
    {
        return ['reason' => 'lý do đảo'];
    }
}
