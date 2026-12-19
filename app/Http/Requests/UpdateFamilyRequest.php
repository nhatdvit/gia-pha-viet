<?php

namespace App\Http\Requests;

use App\Enums\EndReason;
use App\Enums\FamilyKind;
use Illuminate\Validation\Rule;

class UpdateFamilyRequest extends RelationRequest
{
    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::enum(FamilyKind::class)],
            'start_year' => ['nullable', 'integer', 'between:1000,'.now()->year],
            'end_year' => ['nullable', 'integer', 'between:1000,'.now()->year, Rule::when($this->filled('start_year'), 'gte:start_year')],
            'end_reason' => ['nullable', Rule::enum(EndReason::class)],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function familyData(): array
    {
        return array_map(fn ($v) => $v === '' ? null : $v, $this->validated());
    }
}
