<?php

namespace App\Http\Requests;

class UpdateMemberRequest extends MemberRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('member'));
    }
}
