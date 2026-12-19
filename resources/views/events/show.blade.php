@extends('layouts.app')
@section('title', $event->title.' – '.config('app.name'))
@section('page-title', $event->title)
@section('back', route('events.index'))

@section('content')
@php
    $admin = auth()->user()->can('event.manage');
    $weekdays = ['Chủ nhật', 'Thứ hai', 'Thứ ba', 'Thứ tư', 'Thứ năm', 'Thứ sáu', 'Thứ bảy'];
    $when = $next ?? ($event->recurrence->value === 'none' ? $event->starts_at : null);
    $open = $event->acceptsRegistration() && $event->starts_at->isFuture() && (! $event->registration_deadline || $event->registration_deadline->isFuture());
@endphp
<div class="row g-3" style="max-width: 900px">
    <div class="col-12">
        <div class="nh-card p-3 p-md-4">
            <div class="d-flex flex-wrap gap-2 mb-2">
                <span class="badge text-bg-light border"><i class="bi {{ $event->type->icon() }} me-1"></i>{{ $event->type->label() }}</span>
                <span class="badge text-bg-light border">{{ $event->recurrence->label() }}</span>
                @if ($event->lunarLabel())<span class="badge text-bg-light border">{{ $event->lunarLabel() }}</span>@endif
            </div>
            <h2 class="h4">{{ $event->title }}</h2>
            <dl class="row mb-0">
                <dt class="col-4 col-md-3 text-secondary fw-normal">{{ $event->recurrence->value === 'none' ? 'Thời gian' : 'Lần tới' }}</dt>
                <dd class="col-8 col-md-9">
                    @if ($when)
                        {{ $weekdays[$when->dayOfWeek] }}, {{ $when->format('d/m/Y') }}
                        @if ($event->starts_at->format('H:i') !== '00:00') · {{ $event->starts_at->format('H:i') }}@if ($event->ends_at) – {{ $event->ends_at->format('H:i') }}@endif @endif
                        @if ($event->recurrence->value === 'none' && $when->isPast())<span class="badge text-bg-secondary ms-1">Đã diễn ra</span>@endif
                    @else — @endif
                </dd>
                @if ($event->location)<dt class="col-4 col-md-3 text-secondary fw-normal">Địa điểm</dt><dd class="col-8 col-md-9">{{ $event->location }}</dd>@endif
                @if ($event->relatedMember)<dt class="col-4 col-md-3 text-secondary fw-normal">Liên quan</dt><dd class="col-8 col-md-9"><a href="{{ route('members.show', $event->relatedMember) }}">{{ $event->relatedMember->full_name }}</a></dd>@endif
            </dl>
            @if ($event->description)<hr><div style="white-space: pre-line">{{ $event->description }}</div>@endif
            @if ($admin)
                <div class="d-flex gap-2 mt-3 flex-wrap">
                    <a href="{{ route('events.edit', $event) }}" class="btn btn-primary flex-fill"><i class="bi bi-pencil me-1"></i>Sửa</a>
                    <form method="POST" action="{{ route('events.destroy', $event) }}" class="flex-fill" data-confirm="Xóa sự kiện này?">
                        @csrf @method('DELETE')
                        <button class="btn btn-outline-danger w-100" type="submit"><i class="bi bi-trash me-1"></i>Xóa</button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    @if ($event->acceptsRegistration())
    <div class="col-12">
        <div class="nh-card p-3 p-md-4">
            <h3 class="nh-section-title">Đăng ký tham gia</h3>
            @error('registration')<div class="alert alert-danger">{{ $message }}</div>@enderror
            <p class="text-secondary small">
                @if ($event->capacity)Đã giữ {{ $seats }}/{{ $event->capacity }} chỗ. @else Đã có {{ $seats }} người đăng ký tham gia. @endif
                @if ($event->registration_deadline)Hạn đăng ký: {{ $event->registration_deadline->format('d/m/Y') }}.@endif
            </p>
            @if ($mine)<div class="alert alert-info py-2">Bạn đã chọn: <strong>{{ $mine->status->label() }}</strong>@if ($mine->guests_count) (+{{ $mine->guests_count }} người đi cùng)@endif</div>@endif
            @if ($open)
                <form method="POST" action="{{ route('events.register', $event) }}" class="row g-3" novalidate>
                    @csrf
                    <div class="col-12 col-md-5"><label class="form-label" for="status">Bạn sẽ</label>
                        <select id="status" name="status" class="form-select">@foreach (\App\Enums\ParticipantStatus::cases() as $s)<option value="{{ $s->value }}" @selected(old('status', $mine?->status->value ?? 'going') === $s->value)>{{ $s->label() }}</option>@endforeach</select></div>
                    <div class="col-12 col-md-3"><label class="form-label" for="guests_count">Số người đi cùng</label>
                        <input id="guests_count" type="number" inputmode="numeric" min="0" max="20" name="guests_count" class="form-control @error('guests_count') is-invalid @enderror" value="{{ old('guests_count', $mine?->guests_count ?? 0) }}">
                        @error('guests_count')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-12 col-md-4"><label class="form-label" for="note">Ghi chú</label><input id="note" name="note" maxlength="255" class="form-control" value="{{ old('note', $mine?->note) }}"></div>
                    <div class="col-12 d-flex gap-2">
                        <button class="btn btn-primary flex-fill flex-md-grow-0" type="submit" data-loading>{{ $mine ? 'Cập nhật' : 'Đăng ký' }}</button>
                    </div>
                </form>
                @if ($mine)
                    <form method="POST" action="{{ route('events.unregister', $event) }}" class="mt-2" data-confirm="Hủy đăng ký của bạn?">@csrf @method('DELETE')<button class="btn btn-outline-secondary" type="submit">Hủy đăng ký</button></form>
                @endif
            @else
                <p class="mb-0 text-secondary">Sự kiện không còn nhận đăng ký.</p>
            @endif
        </div>
    </div>

    @if ($admin)
    <div class="col-12">
        <div class="nh-card p-2 p-md-3">
            <h3 class="nh-section-title px-2 pt-2">Danh sách đăng ký ({{ $participants->count() }})</h3>
            <table class="table nh-table-stack align-middle mb-0">
                <thead><tr><th>Người dùng</th><th>Trạng thái</th><th>Đi cùng</th><th>Ghi chú</th></tr></thead>
                <tbody>
                @forelse ($participants as $p)
                    <tr><td data-label="Người dùng" class="nh-title">{{ $p->user->name }}</td><td data-label="Trạng thái">{{ $p->status->label() }}</td><td data-label="Đi cùng">{{ $p->guests_count }}</td><td data-label="Ghi chú">{{ $p->note ?: '—' }}</td></tr>
                @empty
                    <tr><td colspan="4" class="text-secondary">Chưa có ai đăng ký.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif
    @endif
</div>
@endsection
