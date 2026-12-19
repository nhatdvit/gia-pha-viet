<?php

namespace App\Http\Requests;

use App\Support\ClanProfile;
use Illuminate\Foundation\Http\FormRequest;

class ClanProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('settings.manage');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = [];
        foreach (ClanProfile::FIELDS as $field => $max) {
            $rules[$field] = ['nullable', 'string', "max:{$max}"];
        }
        $rules['surname'] = ['required', 'string', 'max:'.ClanProfile::FIELDS['surname']];

        return $rules;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'surname' => 'họ', 'branch' => 'chi', 'sub_branch' => 'cành', 'place' => 'quê quán / từ đường',
            'motto' => 'câu đề từ', 'couplet_right' => 'vế đối bên phải', 'couplet_left' => 'vế đối bên trái',
        ];
    }
}
