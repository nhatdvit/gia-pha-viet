@extends('layouts.app')
@section('title', $item->title.' – '.config('app.name'))
@section('page-title', 'Tư liệu')
@section('back', route('library.index'))

@section('content')
<div class="nh-card p-3 p-md-4" style="max-width: 900px">
    <h1 class="h4 text-break">{{ $item->title }}</h1>
    <div class="small text-secondary mb-3">{{ $item->kindLabel() }} · {{ $item->media->original_name }} · {{ number_format($item->media->size / 1048576, 1, ',', '.') }} MB @if ($admin) · {{ $item->creator?->name }}, {{ $item->created_at->format('d/m/Y') }}@endif</div>
    @if ($item->description)<p style="white-space: pre-line">{{ $item->description }}</p>@endif

    @if ($item->media->isImage())
        <img src="{{ route('library.file', $item) }}" alt="{{ $item->title }}" class="img-fluid rounded border mb-3">
    @else
        <a class="btn btn-outline-primary mb-3" href="{{ route('library.file', $item) }}" target="_blank" rel="noopener"><i class="bi bi-eye me-1"></i>Xem PDF</a>
    @endif

    <div class="d-flex gap-2 flex-wrap">
        @if ($canDownload)<a class="btn btn-primary" href="{{ route('library.download', $item) }}"><i class="bi bi-download me-1"></i>Tải về</a>@endif
        @if ($admin)
            <a class="btn btn-outline-secondary" href="{{ route('library.edit', $item) }}">Sửa</a>
            <form method="POST" action="{{ route('library.destroy', $item) }}" data-confirm="Xóa tư liệu này?">@csrf @method('DELETE')<button class="btn btn-outline-danger" type="submit">Xóa</button></form>
        @endif
    </div>
</div>
@endsection
