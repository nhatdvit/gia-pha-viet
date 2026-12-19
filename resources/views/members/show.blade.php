@extends('layouts.app')
@section('title', $member->full_name.' – '.config('app.name'))
@section('page-title', $member->full_name)
@section('back', route('members.index'))

@section('content')
@php $private = auth()->user()->can('viewPrivate', $member); @endphp
<div class="row g-3" style="max-width: 1000px">
    <div class="col-12">
        <div class="nh-card nh-hero-card p-3 p-md-4 d-flex gap-3 align-items-center flex-wrap">
            <x-avatar :member="$member" :size="96" />
            <div class="flex-grow-1 nh-hero-card__body">
                <h2 class="h4 mb-1">{{ $member->full_name }}</h2>
                @if ($member->title)<div class="fw-semibold" style="color: var(--nh-burgundy)">{{ $member->title }}</div>@endif
                @if ($member->display_name)<div class="text-secondary">Thường gọi: {{ $member->display_name }}</div>@endif
                <div class="mt-2 d-flex gap-2 flex-wrap nh-hero-card__chips">
                    <span class="badge {{ $member->status->value === 'deceased' ? 'text-bg-secondary' : 'text-bg-success' }}">{{ $member->status->label() }}</span>
                    @if ($member->generation)<span class="badge text-bg-light border">Đời {{ $member->generation }}</span>@endif
                    <span class="badge text-bg-light border">{{ $member->gender->label() }}</span>
                    @if ($member->is_in_law)<span class="badge text-bg-light border">Con dâu/rể</span>@endif
                </div>
            </div>
            <div class="nh-actionbar nh-hero-card__actions w-100 w-md-auto">
                <a href="{{ route('tree.index', ['root' => $member->uuid]) }}" class="btn btn-outline-secondary"><i class="bi bi-diagram-3 me-1"></i>Xem cây</a>
                @can('update', $member)
                    <a href="{{ route('members.edit', $member) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Sửa</a>
                @endcan
                @can('viewHistory', $member)
                    <a href="{{ route('members.history', $member) }}" class="btn btn-outline-secondary"><i class="bi bi-clock-history me-1"></i>Lịch sử</a>
                @endcan
                @can('delete', $member)
                    <form method="POST" action="{{ route('members.destroy', $member) }}" data-confirm="Xóa thành viên {{ $member->full_name }}? Hồ sơ sẽ được ẩn khỏi gia phả.">
                        @csrf @method('DELETE')
                        <button class="btn btn-outline-danger" type="submit"><i class="bi bi-trash me-1"></i>Xóa</button>
                    </form>
                @endcan
            </div>
        </div>
    </div>

    <div class="col-12 col-md-6">
        <div class="nh-card p-3 p-md-4 h-100">
            <h3 class="nh-section-title">Thông tin</h3>
            <dl class="row mb-0 gy-2">
                <dt class="col-5 text-secondary fw-normal">Ngày sinh</dt><dd class="col-7 mb-0">{{ $member->birthLabel($private) }}
                    @if ($private && $member->birth_lunar_day && $member->birth_lunar_month)<small class="text-secondary d-block">Âm lịch: {{ $member->birth_lunar_day }}/{{ $member->birth_lunar_month }}</small>@endif</dd>
                @if ($member->status->value === 'deceased')
                    <dt class="col-5 text-secondary fw-normal">Ngày mất</dt><dd class="col-7 mb-0">{{ $member->deathLabel() }}
                        @if ($member->death_lunar_day && $member->death_lunar_month)<small class="text-secondary d-block">Giỗ: {{ $member->death_lunar_day }}/{{ $member->death_lunar_month }}{{ $member->death_lunar_leap ? ' (nhuận)' : '' }} âm lịch</small>@endif</dd>
                    @if ($nextMemorial)<dt class="col-5 text-secondary fw-normal">Giỗ tới</dt><dd class="col-7 mb-0">{{ $nextMemorial->format('d/m/Y') }} <small class="text-secondary">(dương lịch)</small></dd>@endif
                    <dt class="col-5 text-secondary fw-normal">Nơi an táng</dt><dd class="col-7 mb-0">{{ $member->burial_place ?: '—' }}</dd>
                @endif
                <dt class="col-5 text-secondary fw-normal">Quê quán</dt><dd class="col-7 mb-0">{{ $member->hometown ?: '—' }}</dd>
            </dl>
        </div>
    </div>

    <div class="col-12 col-md-6">
        <div class="nh-card p-3 p-md-4 h-100">
            <h3 class="nh-section-title">Liên hệ</h3>
            @if ($private)
                <dl class="row mb-0 gy-2">
                    <dt class="col-5 text-secondary fw-normal">Điện thoại</dt><dd class="col-7 mb-0">@if ($member->phone)<a href="tel:{{ $member->phone }}">{{ $member->phone }}</a>@else — @endif</dd>
                    <dt class="col-5 text-secondary fw-normal">Email</dt><dd class="col-7 mb-0 text-break">@if ($member->email)<a href="mailto:{{ $member->email }}">{{ $member->email }}</a>@else — @endif</dd>
                    <dt class="col-5 text-secondary fw-normal">Địa chỉ</dt><dd class="col-7 mb-0">{{ $member->address ?: '—' }}</dd>
                </dl>
            @else
                <p class="text-secondary mb-0"><i class="bi bi-lock me-1"></i>Thông tin liên hệ được giữ riêng tư.</p>
            @endif
        </div>
    </div>

    <div class="col-12">
        <div class="nh-card p-3 p-md-4">
            <h3 class="nh-section-title">Tiểu sử</h3>
            @if ($member->biography)
                <div style="white-space: pre-line">{{ $member->biography }}</div>
            @else
                <p class="text-secondary mb-0">Chưa có tiểu sử.</p>
            @endif
        </div>
    </div>

    @include('members._relations')

    @can('link', $member)
    <div class="col-12">
        <div class="nh-card p-3 p-md-4">
            <h3 class="nh-section-title">Tài khoản đăng nhập liên kết</h3>
            @if ($linkedUser)
                <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                    <span>{{ $linkedUser->name }} <span class="text-secondary">({{ $linkedUser->contact() }})</span></span>
                    <form method="POST" action="{{ route('members.unlink', $member) }}" data-confirm="Gỡ liên kết tài khoản khỏi hồ sơ này?">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" type="submit">Gỡ liên kết</button>
                    </form>
                </div>
            @elseif ($linkableUsers->isEmpty())
                <p class="text-secondary mb-0">Không có tài khoản nào chưa liên kết. Hãy mời người dùng ở mục Người dùng.</p>
            @else
                <form method="POST" action="{{ route('members.link', $member) }}" class="d-flex gap-2 flex-wrap">
                    @csrf
                    <select name="user_id" class="form-select" style="max-width: 360px" aria-label="Chọn tài khoản">
                        @foreach ($linkableUsers as $lu)<option value="{{ $lu->id }}">{{ $lu->name }} – {{ $lu->contact() }}</option>@endforeach
                    </select>
                    <button class="btn btn-primary" type="submit">Liên kết</button>
                </form>
                @error('user_id')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
            @endif
        </div>
    </div>
    @endcan
</div>
@endsection