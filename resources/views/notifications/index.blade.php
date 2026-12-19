@extends('layouts.app')
@section('title', 'Thông báo – '.config('app.name'))
@section('page-title', 'Thông báo')
@section('back', route('dashboard'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 gap-2">
    <p class="text-secondary mb-0">{{ $unread > 0 ? $unread.' chưa đọc' : 'Bạn đã đọc hết' }}</p>
    @if ($unread > 0)
        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf
            <button class="btn btn-outline-secondary btn-sm" type="submit"><i class="bi bi-check2-all me-1"></i>Đánh dấu đã đọc hết</button>
        </form>
    @endif
</div>

@if ($notifications->isEmpty())
    <x-empty-state title="Chưa có thông báo" text="Giỗ sắp đến, sự kiện mới và thông báo của dòng họ sẽ hiện ở đây." />
@else
    <div class="nh-list">
        @foreach ($notifications as $n)
            <form method="POST" action="{{ route('notifications.read', $n->id) }}" class="m-0">@csrf
                <button type="submit" class="nh-list__row w-100 border-0 text-start {{ $n->read_at ? '' : 'is-unread' }}">
                    <i class="bi {{ $n->data['icon'] ?? 'bi-bell' }} nh-list__icon"></i>
                    <span class="nh-list__main">
                        <span class="nh-list__title">{{ $n->data['title'] ?? '' }}</span>
                        @if (! empty($n->data['body']))<span class="nh-list__sub">{{ $n->data['body'] }}</span>@endif
                        <span class="nh-list__sub">{{ $n->created_at->diffForHumans() }}</span>
                    </span>
                    @unless ($n->read_at)<span class="nh-dot" aria-label="Chưa đọc"></span>@endunless
                </button>
            </form>
        @endforeach
    </div>
    <div class="mt-3">{{ $notifications->links('pagination::bootstrap-5') }}</div>
@endif
@endsection
