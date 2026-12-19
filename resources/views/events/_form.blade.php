@php
    $v = fn ($key, $default = null) => old($key, $default);
    $mode = $v('date_mode', $event->is_lunar ? 'lunar' : 'solar');
    $err = fn ($k) => $errors->has($k) ? 'is-invalid' : '';
    $feedback = fn ($k) => $errors->has($k) ? '<div class="invalid-feedback d-block">'.e($errors->first($k)).'</div>' : '';
@endphp
<div x-data="{ mode: @js($mode), reg: @js((bool) $v('registration_required', $event->registration_required)) }" class="row g-3">
    <div class="col-12 col-md-4">
        <label class="form-label" for="type">Loại sự kiện</label>
        <select id="type" name="type" class="form-select {{ $err('type') }}">
            @foreach (\App\Enums\EventType::cases() as $t)<option value="{{ $t->value }}" @selected($v('type', $event->type?->value) === $t->value)>{{ $t->label() }}</option>@endforeach
        </select>{!! $feedback('type') !!}
    </div>
    <div class="col-12 col-md-8">
        <label class="form-label" for="title">Tiêu đề</label>
        <input id="title" name="title" maxlength="160" class="form-control {{ $err('title') }}" value="{{ $v('title', $event->title) }}" required>{!! $feedback('title') !!}
    </div>

    <div class="col-12">
        <label class="form-label d-block">Cách tính ngày</label>
        <div class="btn-group w-100" role="group">
            <input type="radio" class="btn-check" name="date_mode" id="dm-solar" value="solar" x-model="mode">
            <label class="btn btn-outline-primary" for="dm-solar">Dương lịch</label>
            <input type="radio" class="btn-check" name="date_mode" id="dm-lunar" value="lunar" x-model="mode">
            <label class="btn btn-outline-primary" for="dm-lunar">Âm lịch (hằng năm)</label>
        </div>
    </div>

    <template x-if="mode === 'solar'">
        <div class="col-12 row g-3 m-0 p-0">
            <div class="col-12 col-md-4"><label class="form-label" for="date">Ngày</label>
                <input id="date" type="date" name="date" class="form-control {{ $err('date') }}" value="{{ $v('date', $event->starts_at?->format('Y-m-d')) }}">{!! $feedback('date') !!}</div>
            <div class="col-6 col-md-4"><label class="form-label" for="time">Giờ bắt đầu</label>
                <input id="time" type="time" name="time" class="form-control {{ $err('time') }}" value="{{ $v('time', $event->starts_at && $event->starts_at->format('H:i') !== '00:00' ? $event->starts_at->format('H:i') : '') }}">{!! $feedback('time') !!}</div>
            <div class="col-6 col-md-4"><label class="form-label" for="end_time">Giờ kết thúc</label>
                <input id="end_time" type="time" name="end_time" class="form-control {{ $err('end_time') }}" value="{{ $v('end_time', $event->ends_at?->format('H:i')) }}">{!! $feedback('end_time') !!}</div>
            <div class="col-12 col-md-6"><label class="form-label" for="recurrence">Lặp lại</label>
                <select id="recurrence" name="recurrence" class="form-select">
                    <option value="none" @selected($v('recurrence', $event->recurrence?->value ?? 'none') === 'none')>Một lần</option>
                    <option value="yearly_solar" @selected($v('recurrence', $event->recurrence?->value) === 'yearly_solar')>Hằng năm (dương lịch)</option>
                </select></div>
        </div>
    </template>

    <template x-if="mode === 'lunar'">
        <div class="col-12 row g-3 m-0 p-0">
            <div class="col-4 col-md-2"><label class="form-label" for="lunar_day">Ngày âm</label>
                <input id="lunar_day" type="number" inputmode="numeric" min="1" max="30" name="lunar_day" class="form-control {{ $err('lunar_day') }}" value="{{ $v('lunar_day', $event->lunar_day) }}">{!! $feedback('lunar_day') !!}</div>
            <div class="col-4 col-md-2"><label class="form-label" for="lunar_month">Tháng âm</label>
                <input id="lunar_month" type="number" inputmode="numeric" min="1" max="12" name="lunar_month" class="form-control {{ $err('lunar_month') }}" value="{{ $v('lunar_month', $event->lunar_month) }}">{!! $feedback('lunar_month') !!}</div>
            <div class="col-4 col-md-2 d-flex align-items-end"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="lunar_leap" id="lunar_leap" value="1" @checked($v('lunar_leap', $event->lunar_leap))><label class="form-check-label" for="lunar_leap">Nhuận</label></div></div>
            <div class="col-12 col-md-4"><label class="form-label" for="time2">Giờ</label>
                <input id="time2" type="time" name="time" class="form-control {{ $err('time') }}" value="{{ $v('time', $event->starts_at && $event->starts_at->format('H:i') !== '00:00' ? $event->starts_at->format('H:i') : '') }}"></div>
            <div class="col-12 form-text">Sự kiện âm lịch tự lặp lại mỗi năm. Ngày 30 của tháng thiếu sẽ làm vào ngày cuối tháng.</div>
        </div>
    </template>

    <div class="col-12"><label class="form-label" for="location">Địa điểm</label>
        <input id="location" name="location" maxlength="200" class="form-control {{ $err('location') }}" value="{{ $v('location', $event->location) }}">{!! $feedback('location') !!}</div>
    <div class="col-12"><label class="form-label" for="description">Mô tả</label>
        <textarea id="description" name="description" rows="4" maxlength="5000" class="form-control {{ $err('description') }}">{{ $v('description', $event->description) }}</textarea>{!! $feedback('description') !!}</div>

    <div class="col-12">
        <label class="form-label" for="related_member_uuid">Liên quan đến thành viên (không bắt buộc)</label>
        <x-person-picker name="related_member_uuid" label="" uid="rm" :exclude="''" />
        @if ($event->relatedMember)<div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="clear_related" value="1" id="clear_related"><label class="form-check-label" for="clear_related">Bỏ liên kết với {{ $event->relatedMember->full_name }}</label></div>@endif
        {!! $feedback('related_member_uuid') !!}
    </div>

    <template x-if="mode === 'solar'">
        <div class="col-12">
            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" role="switch" id="registration_required" name="registration_required" value="1" x-model="reg">
                <label class="form-check-label" for="registration_required">Cho phép đăng ký tham gia (chỉ sự kiện diễn ra một lần)</label>
            </div>
            <div class="row g-3" x-show="reg">
                <div class="col-6"><label class="form-label" for="capacity">Sức chứa (người)</label>
                    <input id="capacity" type="number" inputmode="numeric" min="1" name="capacity" class="form-control {{ $err('capacity') }}" value="{{ $v('capacity', $event->capacity) }}">{!! $feedback('capacity') !!}</div>
                <div class="col-6"><label class="form-label" for="registration_deadline">Hạn đăng ký</label>
                    <input id="registration_deadline" type="date" name="registration_deadline" class="form-control {{ $err('registration_deadline') }}" value="{{ $v('registration_deadline', $event->registration_deadline?->format('Y-m-d')) }}">{!! $feedback('registration_deadline') !!}</div>
            </div>
        </div>
    </template>
</div>
