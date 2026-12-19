@extends('layouts.app')
@section('title', 'Thư viện – '.config('app.name'))
@section('page-title', 'Thư viện')

@section('content')
@if ($admin)<div class="mb-3"><x-page-action :href="route('library.create')" label="Tải tư liệu lên" /></div>@endif
<form method="GET" class="nh-card p-3 mb-3" role="search">
    <div class="row g-2">
        <div class="col-12 col-md-5"><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Tìm theo tiêu đề" aria-label="Tìm tư liệu"></div>
        <div class="col-8 col-md-5"><select name="kind" class="form-select" aria-label="Loại"><option value="">Mọi loại</option>@foreach (\App\Models\LibraryItem::KINDS as $k => $l)<option value="{{ $k }}" @selected($filters['kind'] === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-4 col-md-2"><button class="btn btn-primary w-100" type="submit">Lọc</button></div>
    </div>
</form>

@if ($items->isEmpty())
    <x-empty-state title="Chưa có tư liệu" text="Gia phả, ảnh, bia đá… sẽ được lưu giữ tại đây." />
@else
<div class="nh-list">
    @foreach ($items as $i)
        <a href="{{ route('library.show', $i) }}" class="nh-list__row">
            <i class="bi {{ $i->media->isImage() ? 'bi-image' : 'bi-file-earmark-pdf' }} nh-list__icon"></i>
            <span class="nh-list__main">
                <span class="nh-list__title">{{ $i->title }}</span>
                <span class="nh-list__sub">{{ $i->kindLabel() }} · {{ number_format($i->media->size / 1048576, 1, ',', '.') }} MB @if ($i->visibility === 'admins') · <span class="text-warning-emphasis">Chỉ quản trị</span>@endif</span>
            </span>
            <i class="bi bi-chevron-right nh-list__chev"></i>
        </a>
    @endforeach
</div>
@endif
<div class="mt-3">{{ $items->links() }}</div>
@endsection
