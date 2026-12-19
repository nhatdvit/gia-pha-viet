<?php

namespace App\Http\Requests;

use App\Models\LibraryItem;
use App\Services\MediaService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LibraryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('library.manage');
    }

    public function rules(): array
    {
        $creating = $this->isMethod('post');

        return [
            'title' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:2000'],
            'kind' => ['required', Rule::in(array_keys(LibraryItem::KINDS))],
            'visibility' => ['required', Rule::in(['members', 'admins'])],
            'allow_download' => ['nullable', 'boolean'],
            'file' => [$creating ? 'required' : 'prohibited', 'file', 'max:'.MediaService::MAX_KB,
                'mimes:'.implode(',', array_keys(MediaService::ALLOWED)), 'mimetypes:application/pdf,image/jpeg,image/png,image/webp'],
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'tiêu đề', 'description' => 'mô tả', 'kind' => 'loại', 'visibility' => 'phạm vi xem', 'file' => 'tệp'];
    }

    public function messages(): array
    {
        return ['file.max' => 'Tệp tối đa 20 MB.', 'file.mimes' => 'Chỉ nhận PDF, JPG, PNG, WebP.', 'file.mimetypes' => 'Chỉ nhận PDF, JPG, PNG, WebP.', 'file.prohibited' => 'Không thể thay tệp; hãy xóa và tải mục mới.'];
    }

    public function payload(): array
    {
        return array_merge($this->safe()->only(['title', 'description', 'kind', 'visibility']), ['allow_download' => $this->boolean('allow_download')]);
    }
}
