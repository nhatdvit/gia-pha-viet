<?php

namespace App\Http\Requests;

use App\Enums\ChildRelation;
use App\Models\Member;
use Illuminate\Validation\Rule;

class AddParentsRequest extends RelationRequest
{
    public function rules(): array
    {
        return [
            'father_uuid' => ['nullable', 'required_without:mother_uuid', ...$this->memberUuidRule()],
            'mother_uuid' => ['nullable', 'required_without:father_uuid', ...$this->memberUuidRule()],
            'relation' => ['required', Rule::enum(ChildRelation::class)],
        ];
    }

    public function father(): ?Member
    {
        return $this->findMember($this->input('father_uuid'));
    }

    public function mother(): ?Member
    {
        return $this->findMember($this->input('mother_uuid'));
    }
}
