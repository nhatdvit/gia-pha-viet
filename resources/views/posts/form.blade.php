@extends('layouts.app')
@php $isNew = ! $post->exists; @endphp
@section('title', ($isNew ? 'Viết bài' : 'Sửa bài').' – '.config('app.name'))
@section('page-title', $isNew ? 'Viết bài' : 'Sửa bài')
@section('back', route('posts.index'))

@section('content')
<form method="POST" action="{{ $isNew ? route('posts.store') : route('posts.update', $post) }}" class="nh-card p-3 p-md-4" style="max-width: 800px" novalidate>
    @csrf @if (! $isNew) @method('PUT') @endif
    <div class="mb-3"><label class="form-label" for="title">Tiêu đề</label><input id="title" name="title" maxlength="190" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $post->title) }}">@error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="mb-3"><label class="form-label" for="body">Nội dung (văn bản thuần, xuống dòng được giữ nguyên)</label><textarea id="body" name="body" rows="10" maxlength="20000" class="form-control @error('body') is-invalid @enderror">{{ old('body', $post->body) }}</textarea>@error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="form-check mb-3"><input type="hidden" name="is_announcement" value="0"><input class="form-check-input" type="checkbox" id="is_announcement" name="is_announcement" value="1" @checked(old('is_announcement', $post->is_announcement))><label class="form-check-label" for="is_announcement">Đây là thông báo (ghim lên đầu)</label></div>
    <div class="nh-form-actions"><a href="{{ route('posts.index') }}" class="btn btn-light">Hủy</a><button class="btn btn-primary" type="submit" data-loading>Lưu bản nháp</button></div>
</form>
@endsection
