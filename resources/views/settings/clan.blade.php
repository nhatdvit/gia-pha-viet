@extends('layouts.app')
@section('title', 'Cài đặt dòng họ – '.config('app.name'))
@section('page-title', 'Cài đặt dòng họ')
@section('back', route('dashboard'))

@section('content')
<div style="max-width: 760px" x-data="{ surname: @js(old('surname', $profile->get('surname'))), branch: @js(old('branch', $profile->get('branch'))), sub: @js(old('sub_branch', $profile->get('sub_branch'))) }">
    <div class="nh-board mb-3" aria-live="polite">
        <div class="nh-board__center">
            <div class="nh-board__kicker">Xem trước</div>
            <div class="nh-board__title" x-text="('Gia Phả Dòng Họ ' + surname).trim()"></div>
            <div class="nh-board__branch" x-text="[branch, sub].filter(Boolean).join(' · ')"></div>
        </div>
    </div>

    <form method="POST" action="{{ route('settings.clan.update') }}" class="nh-card p-3 p-md-4" novalidate>
        @csrf @method('PUT')
        @php
            $fields = [
                ['surname', 'Họ', 'Đỗ', 'col-12 col-md-4', 'surname'],
                ['branch', 'Chi', 'Chi II', 'col-6 col-md-4', 'branch'],
                ['sub_branch', 'Cành', 'Cành Trưởng', 'col-6 col-md-4', 'sub'],
                ['place', 'Quê quán / nơi đặt từ đường', 'thôn …, xã …, tỉnh …', 'col-12', null],
                ['motto', 'Câu đề từ', \App\Support\ClanProfile::DEFAULT_MOTTO, 'col-12', null],
                ['couplet_right', 'Câu đối – vế bên phải', 'Tổ tông công đức thiên niên thịnh', 'col-12 col-md-6', null],
                ['couplet_left', 'Câu đối – vế bên trái', 'Tử hiếu tôn hiền vạn đại vinh', 'col-12 col-md-6', null],
            ];
        @endphp
        <div class="row g-3">
            @foreach ($fields as [$name, $label, $placeholder, $col, $model])
                <div class="{{ $col }}">
                    <label class="form-label" for="{{ $name }}">{{ $label }}@if ($name === 'surname') <span class="text-danger">*</span>@endif</label>
                    <input id="{{ $name }}" name="{{ $name }}" maxlength="{{ \App\Support\ClanProfile::FIELDS[$name] }}" placeholder="{{ $placeholder }}"
                           class="form-control @error($name) is-invalid @enderror" value="{{ old($name, $profile->get($name)) }}"
                           @if ($model) x-model="{{ $model }}" @endif>
                    @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            @endforeach
        </div>
        <p class="small text-secondary mt-3 mb-0">Tên này hiện trên menu, trang đăng nhập, trang Tổng quan, biển phả đồ và bản in. Trang đăng nhập ai có đường dẫn cũng xem được.</p>
        <div class="nh-form-actions mt-3"><button class="btn btn-primary" type="submit" data-loading>Lưu</button></div>
    </form>
</div>
@endsection
