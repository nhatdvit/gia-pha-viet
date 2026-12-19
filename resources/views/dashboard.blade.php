@extends('layouts.app')
@section('title', 'Tổng quan – '.config('app.name'))
@section('page-title', 'Tổng quan')

@section('own-hall', '1')

@section('content')
@php
    $maxGen = max(1, ...array_values($stats['by_generation'] ?: [1]));
    $genderLabels = ['male' => 'Nam', 'female' => 'Nữ', 'other' => 'Khác', 'unknown' => 'Chưa rõ'];
@endphp
@include('partials.hall')
@if (! $clan->isConfigured())
    @can('settings.manage')
        <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2"><span class="flex-grow-1">Chưa đặt tên dòng họ, chi, cành.</span><a class="btn btn-sm btn-primary" href="{{ route('settings.clan') }}">Cài đặt ngay</a></div>
    @endcan
@endif
<h2 class="h5 mb-3">Xin chào, {{ auth()->user()->name }}</h2>

<div class="row g-2 g-md-3 mb-3">
    @foreach ([['Thành viên', $stats['total'], 'bi-people'], ['Còn sống', $stats['living'], 'bi-heart-pulse'], ['Đã mất', $stats['deceased'], 'bi-flower1'], ['Số đời', $stats['generations'], 'bi-layers']] as [$label, $value, $icon])
        <div class="col-6 col-lg-3">
            <div class="nh-card p-3 h-100 d-flex align-items-center gap-3">
                <i class="bi {{ $icon }} fs-3 text-primary"></i>
                <div><div class="fs-4 fw-bold lh-1">{{ number_format($value) }}</div><div class="small text-secondary">{{ $label }}</div></div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-12 col-lg-6">
        <div class="nh-card p-3 p-md-4 h-100">
            <div class="d-flex justify-content-between align-items-center"><h3 class="nh-section-title border-0 mb-2">Sắp tới (30 ngày)</h3><a href="{{ route('events.index') }}" class="small">Xem tất cả</a></div>
            @forelse ($upcoming as $o)
                <div class="mx-n3 mx-md-n4">@include('events._item', ['o' => $o])</div>
            @empty
                <p class="text-secondary mb-0">Không có sự kiện hay ngày giỗ nào trong 30 ngày tới.</p>
            @endforelse
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="nh-card p-3 p-md-4 h-100">
            <h3 class="nh-section-title border-0 mb-3">Theo thế hệ</h3>
            @forelse ($stats['by_generation'] as $gen => $n)
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="small text-secondary" style="width: 52px">Đời {{ $gen }}</span>
                    <div class="flex-grow-1 bg-light rounded" style="height: 14px" role="img" aria-label="Đời {{ $gen }}: {{ $n }} người">
                        <div class="rounded" style="height: 14px; background: var(--bs-primary); width: {{ round($n / $maxGen * 100) }}%"></div>
                    </div>
                    <span class="small fw-semibold" style="width: 40px; text-align: right">{{ $n }}</span>
                </div>
            @empty
                <p class="text-secondary mb-0">Chưa có dữ liệu thế hệ.</p>
            @endforelse
            <h3 class="nh-section-title border-0 mt-4 mb-2">Giới tính</h3>
            <div class="d-flex flex-wrap gap-2">
                @forelse ($stats['gender'] as $g => $n)<span class="badge text-bg-light border fs-6 fw-normal">{{ $genderLabels[$g] ?? $g }}: {{ $n }}</span>@empty<span class="text-secondary">—</span>@endforelse
                @if ($stats['in_law'])<span class="badge text-bg-light border fs-6 fw-normal">Con dâu/rể: {{ $stats['in_law'] }}</span>@endif
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="nh-card p-3 p-md-4 h-100">
            <h3 class="nh-section-title border-0 mb-2">Thành viên mới thêm</h3>
            @forelse ($recentMembers as $m)
                <a href="{{ route('members.show', $m) }}" class="d-flex justify-content-between py-2 border-bottom text-decoration-none">
                    <span class="text-body">{{ $m->full_name }}</span><span class="small text-secondary">{{ $m->generation ? 'Đời '.$m->generation.' · ' : '' }}{{ $m->created_at->format('d/m/Y') }}</span>
                </a>
            @empty
                <p class="text-secondary mb-0">Chưa có thành viên.</p>
            @endforelse
        </div>
    </div>

    @can('audit.view')
    <div class="col-12 col-lg-6">
        <div class="nh-card p-3 p-md-4 h-100">
            <div class="d-flex justify-content-between align-items-center"><h3 class="nh-section-title border-0 mb-2">Hoạt động gần đây</h3><a href="{{ route('audit.index') }}" class="small">Nhật ký</a></div>
            @forelse ($activity as $a)
                <div class="py-2 border-bottom small"><strong>{{ $a->eventLabel() }}</strong> · {{ $a->user?->name ?? 'Hệ thống' }}<span class="text-secondary d-block">{{ $a->created_at->format('d/m/Y H:i') }}</span></div>
            @empty
                <p class="text-secondary mb-0">Chưa có hoạt động.</p>
            @endforelse
        </div>
    </div>
    @endcan
</div>
@endsection
