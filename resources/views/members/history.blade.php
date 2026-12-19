@extends('layouts.app')
@section('title', 'Lịch sử – '.$member->full_name)
@section('page-title', 'Lịch sử chỉnh sửa')
@section('back', route('members.show', $member))

@section('content')
<div class="nh-card p-3 p-md-4">
    <h2 class="h6 mb-3">{{ $member->full_name }}</h2>
    @if ($logs->isEmpty())
        <x-empty-state title="Chưa có lịch sử" />
    @else
        <table class="table align-middle mb-0 nh-table-stack">
            <thead><tr><th>Hành động</th><th>Thời gian</th><th>Người thực hiện</th><th>Thay đổi</th></tr></thead>
            <tbody>
            @foreach ($logs as $log)
                <tr>
                    <td class="nh-title" data-label="Hành động">{{ $log->eventLabel() }}</td>
                    <td data-label="Thời gian">{{ $log->created_at->format('H:i d/m/Y') }}</td>
                    <td data-label="Người thực hiện">{{ $log->user?->name ?? '—' }}</td>
                    <td class="small text-secondary" data-label="Thay đổi">
                        @foreach (array_keys(($log->old_values ?? []) + ($log->new_values ?? [])) as $key)
                            <div>{{ $key }}:
                                @if (isset($log->old_values[$key])) {{ $log->old_values[$key] }} → @endif
                                {{ $log->new_values[$key] ?? '—' }}</div>
                        @endforeach
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div class="mt-3">{{ $logs->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection