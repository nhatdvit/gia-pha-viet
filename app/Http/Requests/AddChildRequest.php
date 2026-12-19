<?php

namespace App\Http\Requests;

use App\Enums\ChildRelation;
use App\Enums\Gender;
use App\Models\Member;
use Illuminate\Validation\Rule;

class AddChildRequest extends RelationRequest
{
    public function rules(): array
    {
        return [
            'mode' => ['required', Rule::in(['existing', 'new'])],
            'child_uuid' => ['required_if:mode,existing', 'nullable', ...$this->memberUuidRule()],
            'new_full_name' => ['required_if:mode,new', 'nullable', 'string', 'max:120'],
            'new_gender' => ['nullable', Rule::enum(Gender::class)],
            'new_birth_year' => ['nullable', 'integer', 'between:1000,'.now()->year],
            'relation' => ['required', Rule::enum(ChildRelation::class)],
            'birth_order' => ['nullable', 'integer', 'between:1,60'],
        ];
    }

    public function child(): ?Member
    {
        return $this->input('mode') === 'existing' ? $this->findMember($this->input('child_uuid')) : null;
    }

    public function newData(): array
    {
        return ['full_name' => $this->input('new_full_name'), 'gender' => $this->input('new_gender'), 'birth_year' => $this->input('new_birth_year')];
    }
}
