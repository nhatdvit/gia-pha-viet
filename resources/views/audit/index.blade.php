@extends('layouts.app')
@section('title', 'Nhật ký hoạt động – '.config('app.name'))
@section('page-title', 'Nhật ký hoạt động')

@section('content')
<div class="nh-card p-3 p-md-4">
    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4">
            <select name="event" class="form-select" aria-label="Lọc theo sự kiện" onchange="this.form.requestSubmit()">
                <option value="">Tất cả sự kiện</option>
                @foreach ($events as $key => $label)
                    <option value="{{ $key }}" @selected($selected === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </form>

    @if ($logs->isEmpty())
        <x-empty-state title="Chưa có hoạt động nào" text="Các thao tác quan trọng sẽ được ghi lại tại đây." />
    @else
        <div class="nh-list nh-list--cols d-lg-none">
            @foreach ($logs as $log)
                <div class="nh-list__row">
                    <span class="nh-list__main">
                        <span class="nh-list__title">{{ $log->eventLabel() }}</span>
                        <span class="nh-list__sub">{{ $log->subjectLabel() }} · {{ $log->user?->name ?? '—' }}</span>
                        <span class="nh-list__sub">{{ $log->created_at->format('H:i d/m/Y') }}</span>
                    </span>
                </div>
            @endforeach
        </div>
        <div class="d-none d-lg-block">
            <table class="table align-middle mb-0">
                <thead><tr><th>Hành động</th><th>Thời gian</th><th>Người thực hiện</th><th>Đối tượng</th><th>Chi tiết</th><th>IP</th></tr></thead>
                <tbody>
                @foreach ($logs as $log)
                    <tr>
                        <td class="nh-title" data-label="Hành động">{{ $log->eventLabel() }}</td>
                        <td class="text-nowrap" data-label="Thời gian">{{ $log->created_at->format('H:i d/m/Y') }}</td>
                        <td data-label="Người thực hiện">{{ $log->user?->name ?? '—' }}</td>
                        <td data-label="Đối tượng">{{ $log->subjectLabel() }}</td>
                        <td class="small text-secondary" data-label="Chi tiết">
                            @if ($log->old_values || $log->new_values)
                                {{ collect($log->old_values)->map(fn ($v, $k) => "$k: $v")->implode(', ') }}
                                @if ($log->old_values && $log->new_values) → @endif
                                {{ collect($log->new_values)->map(fn ($v, $k) => "$k: $v")->implode(', ') }}
                            @endif
                        </td>
                        <td class="small text-secondary" data-label="IP">{{ $log->ip }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $logs->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection
