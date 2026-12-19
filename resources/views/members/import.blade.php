@extends('layouts.app')
@section('title', 'Nhập từ Excel – '.config('app.name'))
@section('page-title', 'Nhập từ Excel')
@section('back', route('members.index'))

@section('content')
<div style="max-width: 1000px">
    @if (! isset($parsed))
        <div class="nh-card p-3 p-md-4">
            <h2 class="h5">Tải file Excel (.xlsx)</h2>
            <p class="text-secondary">Mỗi dòng là một người. Có thể kèm cột <strong>STT / STT cha / STT mẹ</strong> để tự nối quan hệ. Bạn sẽ được xem trước và chỉ các dòng hợp lệ mới được nhập.</p>
            <a href="{{ route('members.import.template') }}" class="btn btn-outline-primary mb-3"><i class="bi bi-download me-1"></i>Tải file mẫu</a>

            <form method="POST" action="{{ route('members.import.preview') }}" enctype="multipart/form-data" novalidate>
                @csrf
                <label class="form-label" for="import-file">File .xlsx (tối đa {{ \App\Services\MemberImportService::MAX_ROWS }} dòng, 5 MB)</label>
                <input id="import-file" type="file" name="file" accept=".xlsx" class="form-control @error('file') is-invalid @enderror" required>
                @error('file')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                <div class="nh-form-actions">
                    <a href="{{ route('members.index') }}" class="btn btn-light">Hủy</a>
                    <button type="submit" class="btn btn-primary" data-loading>Xem trước</button>
                </div>
            </form>
        </div>
    @else
        @php $s = $parsed['summary']; @endphp
        <div class="nh-card p-3 p-md-4 mb-3">
            <div class="d-flex flex-wrap gap-2 mb-2">
                <span class="badge text-bg-light border fs-6">{{ $s['total'] }} dòng</span>
                <span class="badge text-bg-success fs-6">{{ $s['ok'] }} hợp lệ</span>
                @if ($s['error'])<span class="badge text-bg-danger fs-6">{{ $s['error'] }} lỗi</span>@endif
                @if ($s['warning'])<span class="badge text-bg-warning fs-6">{{ $s['warning'] }} cần lưu ý</span>@endif
            </div>
            @if ($s['error'])
                <p class="mb-0 text-secondary">Các dòng lỗi sẽ được bỏ qua. Bạn có thể sửa file rồi tải lại, hoặc nhập các dòng hợp lệ ngay.</p>
            @endif
        </div>

        <div class="nh-card p-2 p-md-3 mb-3">
            <table class="table nh-table-stack align-middle mb-0">
                <thead><tr><th>Dòng</th><th>Họ và tên</th><th>Thông tin</th><th>Kết quả</th></tr></thead>
                <tbody>
                @foreach ($parsed['rows'] as $row)
                    @php $d = $row['data']; @endphp
                    <tr class="{{ $row['errors'] ? 'table-danger' : '' }}">
                        <td data-label="Dòng">{{ $row['line'] }}</td>
                        <td data-label="Họ và tên" class="nh-title">{{ $d['full_name'] ?? '—' }}</td>
                        <td data-label="Thông tin" class="small">
                            {{ \App\Enums\Gender::from($d['gender'])->label() }}@if ($d['generation']) · Đời {{ $d['generation'] }}@endif
                            @if ($d['birth_year']) · sinh {{ $d['birth_year'] }}@endif @if ($d['death_year']) · mất {{ $d['death_year'] }}@endif
                            @if ($row['father'] || $row['mother']) · cha/mẹ: {{ $row['father'] ?? '?' }}/{{ $row['mother'] ?? '?' }}@endif
                        </td>
                        <td data-label="Kết quả" class="small">
                            @foreach ($row['errors'] as $e)<div class="text-danger"><i class="bi bi-x-circle me-1"></i>{{ $e }}</div>@endforeach
                            @foreach ($row['warnings'] as $w)<div class="text-warning-emphasis"><i class="bi bi-exclamation-triangle me-1"></i>{{ $w }}</div>@endforeach
                            @if (! $row['errors'] && ! $row['warnings'])<span class="text-success"><i class="bi bi-check-circle me-1"></i>Hợp lệ</span>@endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('members.import.store') }}" class="nh-form-actions" data-confirm="Nhập {{ $s['ok'] }} thành viên vào gia phả?">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <a href="{{ route('members.import') }}" class="btn btn-light">Tải file khác</a>
            <button type="submit" class="btn btn-primary" data-loading @disabled(! $s['ok'])>Nhập {{ $s['ok'] }} dòng hợp lệ</button>
        </form>
    @endif
</div>
@endsection
