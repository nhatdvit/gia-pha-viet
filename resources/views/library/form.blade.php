@extends('layouts.app')
@php $isNew = ! $item->exists; @endphp
@section('title', ($isNew ? 'Tải tư liệu lên' : 'Sửa tư liệu').' – '.config('app.name'))
@section('page-title', $isNew ? 'Tải tư liệu lên' : 'Sửa tư liệu')
@section('back', route('library.index'))

@section('content')
@php $err = fn ($k) => $errors->has($k) ? 'is-invalid' : ''; @endphp
<form method="POST" enctype="multipart/form-data" action="{{ $isNew ? route('library.store') : route('library.update', $item) }}" class="nh-card p-3 p-md-4" style="max-width: 700px" novalidate>
    @csrf @if (! $isNew) @method('PUT') @endif
    @if ($isNew)
    <div class="mb-3"><label class="form-label" for="file">Tệp (PDF, JPG, PNG, WebP – tối đa 20 MB)</label>
        <input id="file" type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="form-control {{ $err('file') }}">@error('file')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
    @endif
    <div class="mb-3"><label class="form-label" for="title">Tiêu đề</label><input id="title" name="title" maxlength="190" class="form-control {{ $err('title') }}" value="{{ old('title', $item->title) }}">@error('title')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
    <div class="row g-3 mb-3">
        <div class="col-12 col-md-6"><label class="form-label" for="kind">Loại</label><select id="kind" name="kind" class="form-select">@foreach (\App\Models\LibraryItem::KINDS as $k => $l)<option value="{{ $k }}" @selected(old('kind', $item->kind) === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-12 col-md-6"><label class="form-label" for="visibility">Ai được xem</label><select id="visibility" name="visibility" class="form-select"><option value="members" @selected(old('visibility', $item->visibility) === 'members')>Mọi thành viên</option><option value="admins" @selected(old('visibility', $item->visibility) === 'admins')>Chỉ quản trị</option></select></div>
    </div>
    <div class="mb-3"><label class="form-label" for="description">Mô tả</label><textarea id="description" name="description" rows="3" maxlength="2000" class="form-control {{ $err('description') }}">{{ old('description', $item->description) }}</textarea>@error('description')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
    <div class="form-check mb-3"><input type="hidden" name="allow_download" value="0"><input class="form-check-input" type="checkbox" id="allow_download" name="allow_download" value="1" @checked(old('allow_download', $item->allow_download))><label class="form-check-label" for="allow_download">Cho phép thành viên tải về</label></div>
    <div class="nh-form-actions"><a href="{{ route('library.index') }}" class="btn btn-light">Hủy</a><button class="btn btn-primary" type="submit" data-loading>Lưu</button></div>
</form>
@endsection
