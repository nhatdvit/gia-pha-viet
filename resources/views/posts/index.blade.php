@extends('layouts.app')
@section('title', 'Tin tức – '.config('app.name'))
@section('page-title', 'Tin tức & thông báo')

@section('content')
<div class="d-flex gap-2 flex-wrap mb-3">
    @if ($admin)<x-page-action :href="route('posts.create')" label="Viết bài" />@endif
    <form method="POST" action="{{ route('posts.read-all') }}">@csrf<button class="btn btn-outline-secondary" type="submit"><i class="bi bi-check2-all me-1"></i>Đánh dấu đã đọc hết</button></form>
</div>
<div class="nh-list">
    @forelse ($posts as $p)
        <a href="{{ route('posts.show', $p) }}" class="nh-list__row">
            <div class="nh-list__main">
                <div class="d-flex gap-2 flex-wrap align-items-center">
                    @if ($p->is_announcement)<span class="badge text-bg-danger">Thông báo</span>@endif
                    @if (! $p->isPublished())<span class="badge text-bg-warning">Nháp</span>@elseif (! $p->is_read)<span class="badge text-bg-primary">Mới</span>@endif
                    <span class="fw-semibold text-body text-break">{{ $p->title }}</span>
                </div>
                <div class="small text-secondary text-break">{{ $p->excerpt() }}</div>
                <div class="small text-secondary">{{ ($p->published_at ?? $p->created_at)->format('d/m/Y') }} · {{ $p->author?->name }}</div>
            </div>
            <i class="bi bi-chevron-right nh-list__chev"></i>
        </a>
    @empty
        <div class="p-3"><x-empty-state title="Chưa có bài viết" text="Thông báo và tin của dòng họ sẽ hiện ở đây." /></div>
    @endforelse
</div>
<div class="mt-3">{{ $posts->links() }}</div>
@endsection
