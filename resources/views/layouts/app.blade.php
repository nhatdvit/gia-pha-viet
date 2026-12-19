@extends('layouts.base')

@php
    $nav = collect(config('navigation'))->filter(fn ($i) => ! $i['can'] || auth()->user()->can($i['can']))->values();
    $tabs = $nav->where('primary', true)->take(4);
    $collapsed = request()->cookie('nh_sidebar') === '1';
    $initial = mb_strtoupper(mb_substr(trim(auth()->user()->name), 0, 1));
    $avatarUrl = auth()->user()->avatarUrl();
@endphp

@section('body')
<div class="d-md-flex nh-shell{{ $collapsed ? ' nh-collapsed' : '' }}">
    {{-- Sidebar (desktop) / thanh biểu tượng bên trái (tablet). Mobile dùng thanh tab dưới + bảng "Thêm". --}}
    <aside id="sidebar" class="nh-sidebar d-none d-md-block" aria-label="Menu chính">
        <div class="p-4 pb-3 nh-sidebar__brand">
            <a href="{{ route('dashboard') }}" class="nh-brand h4 d-block mb-0" title="{{ $clan->fullTitle() }}"><span class="nh-full">{{ $clan->isConfigured() ? $clan->shortName() : 'NHÀ HỌ' }}</span><span class="nh-mini nh-seal">{{ mb_substr($clan->get('surname') ?: 'Họ', 0, 2) }}</span></a>
            <small class="text-white-50 nh-full">{{ $clan->branchLine() ?: 'Gia phả dòng họ' }}</small>
        </div>
        <nav class="nav flex-column mt-2">
            @foreach ($nav as $item)
                <a href="{{ route($item['route']) }}" class="nav-link px-4 {{ request()->routeIs($item['match']) ? 'active' : '' }}" title="{{ $item['label'] }}">
                    <i class="bi {{ $item['icon'] }}"></i><span class="nh-nav-label">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>
    </aside>

    <div class="flex-grow-1 nh-main">
        <header class="nh-topbar d-flex align-items-center gap-2 px-3 px-lg-4{{ View::hasSection('back') ? ' has-back' : '' }}">
            <button type="button" class="nh-sidebar-toggle d-none d-lg-inline-flex" data-sidebar-toggle aria-controls="sidebar" aria-expanded="{{ $collapsed ? 'false' : 'true' }}" aria-label="{{ $collapsed ? 'Mở rộng menu' : 'Thu gọn menu' }}" title="{{ $collapsed ? 'Mở rộng menu' : 'Thu gọn menu' }}"><i class="bi {{ $collapsed ? 'bi-layout-sidebar' : 'bi-layout-sidebar-inset' }}"></i></button>
            @hasSection('back')
                <a href="@yield('back')" class="nh-back" aria-label="Quay lại"><i class="bi bi-chevron-left"></i></a>
            @endif
            <h1 class="h5 mb-0 flex-grow-1 text-truncate">@yield('page-title')</h1>
            <a href="{{ route('notifications.index') }}" class="nh-bell{{ request()->routeIs('notifications.*') ? ' active' : '' }}" aria-label="Thông báo{{ $unreadCount ? ', '.$unreadCount.' chưa đọc' : '' }}" title="Thông báo">
                <i class="bi {{ $unreadCount ? 'bi-bell-fill' : 'bi-bell' }}"></i>
                @if ($unreadCount)<span class="nh-bell__badge">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>@endif
            </a>
            <div class="dropdown">
                <button class="nh-avatar-btn d-lg-none" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Tài khoản">@if ($avatarUrl)<img src="{{ $avatarUrl }}" alt="">@else {{ $initial }} @endif</button>
                <button class="btn btn-sm btn-light border dropdown-toggle d-none d-lg-inline-flex" data-bs-toggle="dropdown" aria-expanded="false">
                    @if ($avatarUrl)<img src="{{ $avatarUrl }}" alt="" width="24" height="24" class="rounded-circle me-2" style="object-fit: cover">@endif
                    {{ auth()->user()->name }}
                    <span class="badge text-bg-secondary ms-2">{{ auth()->user()->role->label() }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('profile.edit') }}">Tài khoản của tôi</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button class="dropdown-item" type="submit">Đăng xuất</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        <main class="nh-content">
            @unless (View::hasSection('own-hall'))
                @include('partials.hall', ['compact' => true])
            @endunless
            @yield('content')
        </main>
    </div>
</div>

{{-- Thanh tab dưới: chỉ mobile (tablet dùng thanh biểu tượng bên trái) --}}
<nav class="nh-bottom-bar d-md-none" aria-label="Điều hướng nhanh">
    @foreach ($tabs as $item)
        <a href="{{ route($item['route']) }}" class="{{ request()->routeIs($item['match']) ? 'active' : '' }}" @if (request()->routeIs($item['match'])) aria-current="page" @endif>
            <i class="bi {{ $item['icon'] }}"></i><span class="text-truncate w-100 text-center">{{ $item['short'] ?? $item['label'] }}</span>
        </a>
    @endforeach
    <button type="button" data-bs-toggle="offcanvas" data-bs-target="#moreSheet" aria-controls="moreSheet" class="{{ $nav->where('primary', false)->contains(fn ($i) => request()->routeIs($i['match'])) ? 'active' : '' }}">
        <i class="bi bi-grid-3x3-gap"></i><span>Thêm</span>
    </button>
</nav>

{{-- Bảng "Thêm" (bottom sheet) trên mobile: mọi mục + tài khoản --}}
<div class="offcanvas offcanvas-bottom nh-sheet d-md-none" tabindex="-1" id="moreSheet" aria-labelledby="moreSheetTitle">
    <div class="nh-sheet__grab" aria-hidden="true"></div>
    <div class="offcanvas-header pb-0">
        <h2 class="offcanvas-title h5" id="moreSheetTitle">Menu</h2>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Đóng"></button>
    </div>
    <div class="offcanvas-body">
        <div class="nh-app-grid">
            @foreach ($nav as $item)
                <a href="{{ route($item['route']) }}" class="{{ request()->routeIs($item['match']) ? 'active' : '' }}">
                    <span class="nh-app-grid__icon"><i class="bi {{ $item['icon'] }}"></i></span>
                    <span class="nh-app-grid__label">{{ $item['short'] ?? $item['label'] }}</span>
                </a>
            @endforeach
        </div>
        <div class="nh-list mt-3">
            <a href="{{ route('profile.edit') }}" class="nh-list__row">
                <span class="nh-avatar-btn" aria-hidden="true">@if ($avatarUrl)<img src="{{ $avatarUrl }}" alt="">@else {{ $initial }} @endif</span>
                <span class="nh-list__main"><span class="nh-list__title">{{ auth()->user()->name }}</span><span class="nh-list__sub">{{ auth()->user()->role->label() }} · Tài khoản của tôi</span></span>
                <i class="bi bi-chevron-right nh-list__chev"></i>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="m-0">@csrf
                <button type="submit" class="nh-list__row w-100 border-0 text-start"><i class="bi bi-box-arrow-right nh-list__icon text-danger"></i><span class="nh-list__main"><span class="nh-list__title text-danger">Đăng xuất</span></span></button>
            </form>
        </div>
    </div>
</div>

{{-- Modal xác nhận dùng chung (bottom sheet trên mobile): form có data-confirm="..." sẽ hỏi trước khi gửi. --}}
<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h2 class="modal-title h5">Xác nhận thao tác</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
            <div class="modal-body" id="confirmModalBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-primary" id="confirmModalOk">Đồng ý</button>
            </div>
        </div>
    </div>
</div>
@endsection
