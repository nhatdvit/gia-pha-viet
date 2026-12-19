<?php

namespace App\Http\Requests;

use App\Services\MemberImportService;
use Illuminate\Foundation\Http\FormRequest;

class ImportPreviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('member.manage');
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'extensions:xlsx', 'mimes:xlsx', 'max:'.(MemberImportService::MAX_BYTES / 1024)],
        ];
    }

    public function attributes(): array
    {
        return ['file' => 'file Excel'];
    }
}
