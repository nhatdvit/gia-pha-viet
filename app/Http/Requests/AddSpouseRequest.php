<?php

namespace App\Http\Requests;

use App\Enums\EndReason;
use App\Enums\FamilyKind;
use App\Models\Member;
use Illuminate\Validation\Rule;

class AddSpouseRequest extends RelationRequest
{
    public function rules(): array
    {
        return [
            'role' => ['required', Rule::in(['husband', 'wife'])],
            'mode' => ['required', Rule::in(['existing', 'new', 'unknown'])],
            'spouse_uuid' => ['required_if:mode,existing', 'nullable', ...$this->memberUuidRule()],
            'new_full_name' => ['required_if:mode,new', 'nullable', 'string', 'max:120'],
            'new_birth_year' => ['nullable', 'integer', 'between:1000,'.now()->year],
            'kind' => ['required', Rule::enum(FamilyKind::class)],
            'start_year' => ['nullable', 'integer', 'between:1000,'.now()->year],
            'end_year' => ['nullable', 'integer', 'between:1000,'.now()->year, Rule::when($this->filled('start_year'), 'gte:start_year')],
            'end_reason' => ['nullable', Rule::enum(EndReason::class)],
        ];
    }

    public function spouse(): ?Member
    {
        return $this->input('mode') === 'existing' ? $this->findMember($this->input('spouse_uuid')) : null;
    }

    public function newData(): array
    {
        return ['full_name' => $this->input('new_full_name'), 'birth_year' => $this->input('new_birth_year')];
    }

    public function familyData(): array
    {
        return array_map(fn ($v) => $v === '' ? null : $v, $this->safe()->only(['kind', 'start_year', 'end_year', 'end_reason']));
    }
}
