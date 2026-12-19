@extends('layouts.app')
@section('title', 'Báo cáo quỹ – '.config('app.name'))
@section('page-title', 'Báo cáo quỹ')
@section('back', route('fund.index'))

@section('content')
@php $fmt = fn ($n) => \App\Models\FundTransaction::format($n); @endphp
@include('fund._tabs')
<form method="GET" class="nh-card p-3 mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-3"><label class="form-label small mb-1" for="from">Từ ngày</label><input id="from" type="date" name="from" value="{{ $from }}" class="form-control @error('from') is-invalid @enderror"></div>
        <div class="col-6 col-md-3"><label class="form-label small mb-1" for="to">Đến ngày</label><input id="to" type="date" name="to" value="{{ $to }}" class="form-control @error('to') is-invalid @enderror">@error('to')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
        <div class="col-6 col-md-2"><button class="btn btn-primary w-100" type="submit">Xem</button></div>
        @if ($admin)<div class="col-6 col-md-4"><a class="btn btn-outline-secondary w-100" href="{{ route('fund.reports.export', ['from' => $from, 'to' => $to]) }}"><i class="bi bi-file-earmark-excel me-1"></i>Xuất Excel</a></div>@endif
    </div>
</form>

<div class="row g-2 mb-3">
    @foreach ([['Đầu kỳ', $report['opening'], ''], ['Thu', $report['income'], 'text-success'], ['Chi', $report['expense'], 'text-danger'], ['Cuối kỳ', $report['closing'], 'fw-bold']] as [$l, $n, $c])
        <div class="col-6 col-lg-3"><div class="nh-card p-3"><div class="small text-secondary">{{ $l }}</div><div class="fs-5 {{ $c }}">{{ $fmt($n) }}</div></div></div>
    @endforeach
</div>

<div class="nh-card p-2 p-md-3">
    <table class="table nh-table-stack align-middle mb-0">
        <thead><tr><th>Loại</th><th>Danh mục</th><th class="text-end">Số phiếu</th><th class="text-end">Tổng</th></tr></thead>
        <tbody>
        @forelse ($report['by_category'] as $r)
            <tr><td data-label="Loại">{{ $r['type'] === 'income' ? 'Thu' : 'Chi' }}</td><td data-label="Danh mục" class="nh-title">{{ $r['category'] }}</td><td data-label="Số phiếu" class="text-end">{{ $r['count'] }}</td><td data-label="Tổng" class="text-end fw-semibold">{{ $fmt($r['total']) }}</td></tr>
        @empty
            <tr><td colspan="4" class="text-secondary">Không có giao dịch đã xác nhận trong kỳ.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
