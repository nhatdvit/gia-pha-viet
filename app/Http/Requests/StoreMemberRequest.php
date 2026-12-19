<?php

namespace App\Http\Requests;

use App\Models\Member;

class StoreMemberRequest extends MemberRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Member::class);
    }
}
