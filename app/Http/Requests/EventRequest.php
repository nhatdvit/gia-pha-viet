<?php

namespace App\Http\Requests;

use App\Enums\EventType;
use App\Models\Member;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('event.manage');
    }

    public function rules(): array
    {
        $solar = fn () => $this->input('date_mode') !== 'lunar';

        return [
            'type' => ['required', Rule::enum(EventType::class)],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:200'],
            'date_mode' => ['required', Rule::in(['solar', 'lunar'])],
            'date' => [Rule::requiredIf($solar), 'nullable', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before:2200-01-01'],
            'time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', Rule::when($this->filled('time'), 'after:time')],
            'recurrence' => ['nullable', Rule::in(['none', 'yearly_solar'])],
            'lunar_day' => [Rule::requiredIf(! $solar()), 'nullable', 'integer', 'between:1,30'],
            'lunar_month' => [Rule::requiredIf(! $solar()), 'nullable', 'integer', 'between:1,12'],
            'lunar_leap' => ['nullable', 'boolean'],
            'related_member_uuid' => ['nullable', 'uuid', Rule::exists('members', 'uuid')->whereNull('deleted_at')],
            'registration_required' => ['nullable', 'boolean'],
            'capacity' => ['nullable', 'integer', 'between:1,5000'],
            'registration_deadline' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('date') && $solar(), 'before_or_equal:date')],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'tiêu đề', 'type' => 'loại sự kiện', 'date' => 'ngày', 'time' => 'giờ bắt đầu', 'end_time' => 'giờ kết thúc',
            'lunar_day' => 'ngày âm lịch', 'lunar_month' => 'tháng âm lịch', 'capacity' => 'sức chứa',
            'registration_deadline' => 'hạn đăng ký', 'location' => 'địa điểm', 'description' => 'mô tả',
        ];
    }

    /** Dữ liệu đã làm sạch cho EventService. */
    public function payload(): array
    {
        $data = $this->validated();
        $data['lunar_leap'] = $this->boolean('lunar_leap');
        $data['registration_required'] = $this->boolean('registration_required');
        if (! empty($data['related_member_uuid'])) {
            $data['related_member_id'] = Member::where('uuid', $data['related_member_uuid'])->value('id');
        } elseif ($this->boolean('clear_related')) {
            $data['related_member_id'] = null;
        }
        unset($data['related_member_uuid']);
        if (! empty($data['registration_deadline'])) {
            $data['registration_deadline'] .= ' 23:59:59';
        }
        $data['recurrence'] = $data['recurrence'] ?? 'none';

        return $data;
    }
}
