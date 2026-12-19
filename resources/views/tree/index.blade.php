@extends('layouts.app')
@section('title', 'Cây gia phả – '.config('app.name'))
@section('page-title', 'Cây gia phả')

{{-- Trang này tự đặt biển đầy đủ, layout không chèn bản thu gọn. --}}
@if ($root) @section('own-hall', '1') @endif

@section('content')
@if (! $root)
    <x-empty-state title="Chưa có thành viên" text="Hãy thêm thành viên và quan hệ gia đình để xem cây gia phả." />
@else
@php $surname = $clan->get('surname') ?: \Illuminate\Support\Str::before(trim($root->full_name), ' '); @endphp

<div id="nh-tree" class="nh-tree nh-card"
     data-root="{{ $root->uuid }}"
     data-data-url="{{ route('tree.data') }}"
     data-search-url="{{ route('tree.search') }}"
     data-member-url="{{ url('/members') }}">
    @include('partials.hall', ['surname' => $surname, 'framed' => false])
    <div class="nh-tree__bar">
        <div class="nh-tree__search position-relative flex-grow-1">
            <i class="bi bi-search" aria-hidden="true"></i>
            <input type="search" class="form-control" placeholder="Tìm người trong dòng họ..." aria-label="Tìm trong cây" autocomplete="off" data-tree-search>
            <button type="button" class="btn btn-primary" data-tree-search-go aria-label="Tìm kiếm"><span>Tìm kiếm</span> <i class="bi bi-chevron-right" aria-hidden="true"></i></button>
            <div class="list-group nh-tree__results" data-tree-results hidden></div>
        </div>
        <button type="button" class="btn btn-outline-secondary" data-tree-home title="Về thủy tổ" aria-label="Về thủy tổ"><i class="bi bi-house"></i></button>
        <button type="button" class="btn btn-outline-secondary" data-tree-compact aria-pressed="false" title="Chế độ gọn (chữ dọc)" aria-label="Chế độ gọn"><i class="bi bi-distribute-vertical"></i></button>
        <button type="button" class="btn btn-outline-secondary" data-tree-print title="In cây (tối đa 8 đời)" aria-label="In cây"><i class="bi bi-printer"></i></button>
    </div>
    <div class="nh-tree__stage" data-tree-stage>
        <svg class="nh-tree__svg" role="img" aria-label="Sơ đồ cây gia phả" data-tree-svg></svg>
        <div class="nh-tree__loading" data-tree-loading>Đang tải cây...</div>
        <div class="nh-tree__zoom btn-group-vertical" role="group" aria-label="Thu phóng">
            <button type="button" class="btn btn-light border" data-tree-zoom="in" aria-label="Phóng to"><i class="bi bi-plus-lg"></i></button>
            <button type="button" class="btn btn-light border" data-tree-zoom="out" aria-label="Thu nhỏ"><i class="bi bi-dash-lg"></i></button>
            <button type="button" class="btn btn-light border" data-tree-zoom="fit" aria-label="Vừa khung"><i class="bi bi-arrows-fullscreen"></i></button>
        </div>
    </div>
    <div class="nh-tree__panel" data-tree-panel hidden></div>
    <div class="nh-tree__legend" aria-label="Chú giải">
        <span><i class="male"></i>Nam</span><span><i class="female"></i>Nữ</span><span><i class="dead"></i>Đã khuất</span><span><i class="adopt"></i>Con nuôi</span><span>⚭ Vợ/chồng</span>
        <label class="nh-tree__mask"><input type="checkbox" data-tree-mask-living checked> Khi in: ẩn năm sinh người còn sống</label>
    </div>
    <p class="nh-tree__hint text-secondary small mb-0">Kéo để di chuyển, chụm/cuộn để thu phóng, chạm vào một người để xem chi tiết.</p>
    <p class="nh-tree__printfoot">{{ $clan->isConfigured() ? $clan->fullTitle() : 'Gia Phả Dòng Họ '.$surname }} · In ngày {{ now()->format('d/m/Y') }}</p>
</div>
@endif
@endsection
