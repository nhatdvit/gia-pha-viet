@extends('layouts.app')
@section('title', $post->title.' – '.config('app.name'))
@section('page-title', $post->is_announcement ? 'Thông báo' : 'Bài viết')
@section('back', route('posts.index'))

@section('content')
<article class="nh-card p-3 p-md-4" style="max-width: 800px">
    <div class="d-flex gap-2 flex-wrap mb-2">
        @if ($post->is_announcement)<span class="badge text-bg-danger">Thông báo</span>@endif
        @if (! $post->isPublished())<span class="badge text-bg-warning">Nháp – thành viên chưa thấy</span>@endif
    </div>
    <h1 class="h4 text-break">{{ $post->title }}</h1>
    <div class="small text-secondary mb-3">{{ ($post->published_at ?? $post->created_at)->format('d/m/Y H:i') }} · {{ $post->author?->name }}@if ($admin && $post->isPublished()) · {{ $readers }} người đã đọc @endif</div>
    <div class="text-break" style="white-space: pre-line">{{ $post->body }}</div>

    @if ($admin)
    <hr>
    <div class="d-flex gap-2 flex-wrap">
        @if ($post->isPublished())
            <form method="POST" action="{{ route('posts.unpublish', $post) }}">@csrf<button class="btn btn-outline-secondary" type="submit">Gỡ về nháp</button></form>
        @else
            <form method="POST" action="{{ route('posts.publish', $post) }}">@csrf<button class="btn btn-primary" type="submit" data-loading>Đăng</button></form>
        @endif
        <a class="btn btn-outline-secondary" href="{{ route('posts.edit', $post) }}">Sửa</a>
        <form method="POST" action="{{ route('posts.destroy', $post) }}" data-confirm="Xóa bài viết này?">@csrf @method('DELETE')<button class="btn btn-outline-danger" type="submit">Xóa</button></form>
    </div>
    @endif
</article>
@endsection
