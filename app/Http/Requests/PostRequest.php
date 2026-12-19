<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('post.manage');
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:190'],
            'body' => ['required', 'string', 'max:20000'],
            'is_announcement' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'tiêu đề', 'body' => 'nội dung'];
    }

    public function payload(): array
    {
        return ['title' => trim($this->validated('title')), 'body' => $this->validated('body'), 'is_announcement' => $this->boolean('is_announcement')];
    }
}
