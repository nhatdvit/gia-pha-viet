@extends('layouts.app')
@section('title', 'Giao dịch quỹ – '.config('app.name'))
@section('page-title', 'Giao dịch quỹ')
@section('back', route('fund.index'))

@section('content')
@include('fund._tabs')
@if ($admin)<div class="mb-3"><x-page-action :href="route('fund.transactions.create')" label="Ghi thu/chi" /></div>@endif

@php $hasFilter = $filters['type'] || $filters['status'] || $filters['category'] || $filters['from'] || $filters['to']; @endphp
<form method="GET" role="search">
    <div class="nh-searchbar">
        <div class="d-flex gap-2">
            <div class="nh-search flex-grow-1"><i class="bi bi-search"></i><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Tìm nội dung, số phiếu" aria-label="Tìm giao dịch" enterkeyhint="search"></div>
            <button class="btn btn-outline-secondary position-relative flex-shrink-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#txFilters" aria-controls="txFilters" aria-label="Bộ lọc"><i class="bi bi-sliders"></i>@if ($hasFilter)<span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger rounded-circle"></span>@endif</button>
        </div>
    </div>
    <div class="offcanvas offcanvas-bottom nh-sheet" tabindex="-1" id="txFilters" aria-labelledby="txFiltersTitle">
        <div class="nh-sheet__grab" aria-hidden="true"></div>
        <div class="offcanvas-header pb-0"><h2 class="offcanvas-title h5" id="txFiltersTitle">Lọc giao dịch</h2><button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Đóng"></button></div>
        <div class="offcanvas-body nh-filter-form"><div class="row g-3">
            <div class="col-6"><select name="type" class="form-select" aria-label="Loại"><option value="">Thu & chi</option><option value="income" @selected($filters['type'] === 'income')>Thu</option><option value="expense" @selected($filters['type'] === 'expense')>Chi</option></select></div>
            @if ($admin)<div class="col-6"><select name="status" class="form-select" aria-label="Trạng thái"><option value="">Mọi trạng thái</option><option value="draft" @selected($filters['status'] === 'draft')>Nháp</option><option value="confirmed" @selected($filters['status'] === 'confirmed')>Đã xác nhận</option></select></div>@endif
            <div class="col-12"><select name="category" class="form-select" aria-label="Danh mục"><option value="">Mọi danh mục</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected((int) $filters['category'] === $c->id)>{{ $c->type->label() }} – {{ $c->name }}</option>@endforeach</select></div>
            <div class="col-6"><input type="date" name="from" value="{{ $filters['from'] }}" class="form-control" aria-label="Từ ngày"></div>
            <div class="col-6"><input type="date" name="to" value="{{ $filters['to'] }}" class="form-control" aria-label="Đến ngày"></div>
            <div class="col-12 d-flex gap-2"><a href="{{ route('fund.transactions.index') }}" class="btn btn-light flex-fill">Xóa lọc</a><button class="btn btn-primary flex-fill" type="submit">Áp dụng</button></div>
        </div></div>
    </div>
</form>

@if ($transactions->isEmpty())
    <x-empty-state title="Không có giao dịch nào" text="Thử đổi bộ lọc hoặc ghi một khoản thu/chi mới." />
@else
<div class="nh-list nh-list--cols d-lg-none">
    @foreach ($transactions as $t)
        <a href="{{ route('fund.transactions.show', $t) }}" class="nh-list__row">
            <i class="bi {{ $t->type->value === 'income' ? 'bi-arrow-down-left-circle text-success' : 'bi-arrow-up-right-circle text-danger' }} nh-list__icon"></i>
            <span class="nh-list__main">
                <span class="nh-list__title">{{ $t->description ?: $t->category->name }}</span>
                <span class="nh-list__sub">{{ $t->occurred_on->format('d/m/Y') }} · {{ $t->category->name }}@if (! $t->isConfirmed()) · <span class="text-warning-emphasis">Nháp</span>@endif @if ($t->reversal_of_id) · Đảo @endif</span>
            </span>
            <span class="nh-list__meta fw-semibold {{ $t->type->value === 'income' ? 'text-success' : 'text-danger' }}">{{ $t->type->value === 'income' ? '+' : '−' }} {{ $t->money() }}</span>
        </a>
    @endforeach
</div>
<div class="nh-card p-3 d-none d-lg-block">
    <table class="table align-middle mb-0">
        <thead><tr><th>Ngày</th><th>Số phiếu</th><th>Nội dung</th><th>Danh mục</th><th class="text-end">Số tiền</th><th></th></tr></thead>
        <tbody>
        @forelse ($transactions as $t)
            <tr>
                <td data-label="Ngày">{{ $t->occurred_on->format('d/m/Y') }}</td>
                <td data-label="Số phiếu">{{ $t->code ?? '—' }} @if (! $t->isConfirmed())<span class="badge text-bg-warning">Nháp</span>@endif @if ($t->reversal_of_id)<span class="badge text-bg-secondary">Đảo</span>@endif</td>
                <td data-label="Nội dung" class="nh-title">{{ $t->description ?: '—' }}</td>
                <td data-label="Danh mục">{{ $t->category->name }}</td>
                <td data-label="Số tiền" class="text-end fw-semibold {{ $t->type->value === 'income' ? 'text-success' : 'text-danger' }}">{{ $t->type->value === 'income' ? '+' : '−' }} {{ $t->money() }}</td>
                <td class="nh-actions"><a class="btn btn-sm btn-outline-primary" href="{{ route('fund.transactions.show', $t) }}">Xem</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-secondary">Không có giao dịch nào.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endif
<div class="mt-3">{{ $transactions->links() }}</div>
@endsection
