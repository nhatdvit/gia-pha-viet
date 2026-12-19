@extends('layouts.app')
@section('title', 'Quỹ họ – '.config('app.name'))
@section('page-title', 'Quỹ họ')

@section('content')
@php $fmt = fn ($n) => \App\Models\FundTransaction::format($n); @endphp
@include('fund._tabs')

<div class="nh-card p-3 p-md-4 mb-3 text-center">
    <div class="text-secondary">Số dư hiện tại</div>
    <div class="display-6 fw-bold {{ $balance < 0 ? 'text-danger' : 'text-primary' }}">{{ $fmt($balance) }}</div>
</div>

<div class="row g-2 g-md-3 mb-3">
    @foreach ([['Tháng này', $month], ['Năm '.now()->year, $year]] as [$label, $r])
        <div class="col-12 col-md-6">
            <div class="nh-card p-3 h-100">
                <div class="fw-semibold mb-2">{{ $label }}</div>
                <div class="d-flex justify-content-between"><span class="text-secondary">Thu</span><span class="text-success fw-semibold">+ {{ $fmt($r['income']) }}</span></div>
                <div class="d-flex justify-content-between"><span class="text-secondary">Chi</span><span class="text-danger fw-semibold">− {{ $fmt($r['expense']) }}</span></div>
            </div>
        </div>
    @endforeach
</div>

@if ($admin)
    <div class="d-flex gap-2 flex-wrap mb-3">
        <a href="{{ route('fund.transactions.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Ghi thu/chi</a>
        @if ($drafts)<a href="{{ route('fund.transactions.index', ['status' => 'draft']) }}" class="btn btn-outline-warning">{{ $drafts }} bản nháp chờ xác nhận</a>@endif
    </div>
@endif

<h2 class="nh-section-title">Giao dịch gần đây</h2>
<div class="nh-card mb-3">
    @forelse ($recent as $t)
        <a href="{{ route('fund.transactions.show', $t) }}" class="nh-event-row text-decoration-none">
            <div class="flex-grow-1 min-w-0">
                <div class="fw-semibold text-body">{{ $t->description ?: $t->category->name }}</div>
                <div class="small text-secondary">{{ $t->occurred_on->format('d/m/Y') }} · {{ $t->category->name }} · {{ $t->code }}</div>
            </div>
            <div class="fw-semibold {{ $t->type->value === 'income' ? 'text-success' : 'text-danger' }}">{{ $t->type->value === 'income' ? '+' : '−' }} {{ $t->money() }}</div>
        </a>
    @empty
        <p class="p-3 mb-0 text-secondary">Chưa có giao dịch nào được xác nhận.</p>
    @endforelse
</div>

@if ($admin)
<div class="nh-card p-3 p-md-4">
    <h2 class="nh-section-title border-0">Cài đặt quỹ</h2>
    <form method="POST" action="{{ route('fund.settings') }}">
        @csrf @method('PUT')
        <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" role="switch" id="visible" name="visible" value="1" @checked($visible)><label class="form-check-label" for="visible">Cho thành viên xem tổng quan và các giao dịch đã xác nhận</label></div>
        <div class="form-check form-switch mb-1"><input class="form-check-input" type="checkbox" role="switch" id="second" name="second" value="1" @checked($secondConfirmer)><label class="form-check-label" for="second">Người xác nhận phải khác người tạo (áp dụng khi có từ 2 quản trị)</label></div>
        <div class="form-text mb-3">Hiện tại: {{ $secondActive ? 'đang bắt buộc hai người' : 'một người có thể tự xác nhận' }}.</div>
        <button class="btn btn-primary" type="submit" data-loading>Lưu cài đặt</button>
    </form>
</div>
@endif
@endsection
