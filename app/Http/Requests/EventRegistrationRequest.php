<?php

namespace App\Http\Requests;

use App\Enums\ParticipantStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('event.register');
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ParticipantStatus::class)],
            'guests_count' => ['nullable', 'integer', 'between:0,20'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['guests_count' => 'số người đi cùng', 'note' => 'ghi chú'];
    }
}
