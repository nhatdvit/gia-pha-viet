@extends('layouts.app')
@section('title', ($transaction->code ?? 'Bản nháp').' – '.config('app.name'))
@section('page-title', $transaction->code ?? 'Bản nháp')
@section('back', route('fund.transactions.index'))

@section('content')
@php $t = $transaction; $income = $t->type->value === 'income'; @endphp
<div class="row g-3" style="max-width: 800px">
    <div class="col-12">
        <div class="nh-card p-3 p-md-4">
            <div class="d-flex flex-wrap gap-2 mb-2">
                <span class="badge {{ $t->isConfirmed() ? 'text-bg-success' : 'text-bg-warning' }}">{{ $t->status->label() }}</span>
                <span class="badge text-bg-light border">{{ $t->type->label() }} · {{ $t->category->name }}</span>
                @if ($t->reversalOf)<span class="badge text-bg-secondary">Phiếu đảo của <a class="text-white" href="{{ route('fund.transactions.show', $t->reversalOf) }}">{{ $t->reversalOf->code }}</a></span>@endif
                @if ($t->reversedBy)<span class="badge text-bg-secondary">Đã có phiếu đảo{{ $t->reversedBy->code ? ': '.$t->reversedBy->code : ' (nháp)' }}</span>@endif
            </div>
            <div class="display-6 fw-bold {{ $income ? 'text-success' : 'text-danger' }}">{{ $income ? '+' : '−' }} {{ $t->money() }}</div>
            <dl class="row mt-3 mb-0">
                <dt class="col-5 col-md-4 text-secondary fw-normal">Ngày phát sinh</dt><dd class="col-7 col-md-8">{{ $t->occurred_on->format('d/m/Y') }}</dd>
                <dt class="col-5 col-md-4 text-secondary fw-normal">Nội dung</dt><dd class="col-7 col-md-8">{{ $t->description ?: '—' }}</dd>
                @if ($admin)
                    <dt class="col-5 col-md-4 text-secondary fw-normal">Người nộp/nhận</dt><dd class="col-7 col-md-8">{{ $t->counterparty_name ?: '—' }}@if ($t->member) (<a href="{{ route('members.show', $t->member) }}">{{ $t->member->full_name }}</a>)@endif</dd>
                    <dt class="col-5 col-md-4 text-secondary fw-normal">Người tạo</dt><dd class="col-7 col-md-8">{{ $t->creator?->name ?? '—' }}</dd>
                    @if ($t->isConfirmed())<dt class="col-5 col-md-4 text-secondary fw-normal">Người xác nhận</dt><dd class="col-7 col-md-8">{{ $t->confirmer?->name ?? '—' }} · {{ $t->confirmed_at->format('d/m/Y H:i') }}</dd>@endif
                @endif
                @if ($t->reversal_reason)<dt class="col-5 col-md-4 text-secondary fw-normal">Lý do đảo</dt><dd class="col-7 col-md-8">{{ $t->reversal_reason }}</dd>@endif
            </dl>
        </div>
    </div>

    @if ($admin && ! $t->isConfirmed())
    <div class="col-12">
        <div class="nh-card p-3 p-md-4">
            @error('confirm')<div class="alert alert-danger">{{ $message }}</div>@enderror
            @error('status')<div class="alert alert-danger">{{ $message }}</div>@enderror
            <p class="text-secondary">Bản nháp chưa ảnh hưởng số dư. Sau khi xác nhận sẽ <strong>không thể sửa hay xóa</strong>; nếu sai chỉ có thể tạo phiếu đảo.@if ($needsSecond) Người xác nhận phải khác người tạo.@endif</p>
            <div class="d-flex gap-2 flex-wrap">
                <form method="POST" action="{{ route('fund.transactions.confirm', $t) }}" class="flex-fill" data-confirm="Xác nhận giao dịch {{ $t->money() }}? Sau đó không thể sửa hoặc xóa.">@csrf<button class="btn btn-primary w-100" type="submit" data-loading>Xác nhận</button></form>
                <a href="{{ route('fund.transactions.edit', $t) }}" class="btn btn-outline-secondary flex-fill">Sửa</a>
                <form method="POST" action="{{ route('fund.transactions.destroy', $t) }}" class="flex-fill" data-confirm="Xóa bản nháp này?">@csrf @method('DELETE')<button class="btn btn-outline-danger w-100" type="submit">Xóa</button></form>
            </div>
        </div>
    </div>
    @endif

    @if ($admin && $t->isConfirmed() && ! $t->reversal_of_id && ! $t->reversedBy)
    <div class="col-12">
        <div class="nh-card p-3 p-md-4">
            <h3 class="nh-section-title">Đảo giao dịch</h3>
            @error('reverse')<div class="alert alert-danger">{{ $message }}</div>@enderror
            <form method="POST" action="{{ route('fund.transactions.reverse', $t) }}" novalidate>
                @csrf
                <label class="form-label" for="reason">Lý do đảo (bắt buộc)</label>
                <input id="reason" name="reason" maxlength="200" class="form-control @error('reason') is-invalid @enderror" value="{{ old('reason') }}">
                @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <button class="btn btn-outline-danger mt-3" type="submit" data-loading>Tạo phiếu đảo</button>
            </form>
        </div>
    </div>
    @endif
</div>
@endsection
