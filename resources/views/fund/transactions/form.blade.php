@extends('layouts.app')
@php $isNew = ! $transaction->exists; $locked = (bool) $transaction->reversal_of_id; @endphp
@section('title', ($isNew ? 'Ghi thu/chi' : 'Sửa bản nháp').' – '.config('app.name'))
@section('page-title', $isNew ? 'Ghi thu/chi' : 'Sửa bản nháp')
@section('back', route('fund.transactions.index'))

@section('content')
@php
    $v = fn ($k, $d = null) => old($k, $d);
    $err = fn ($k) => $errors->has($k) ? 'is-invalid' : '';
    $fb = fn ($k) => $errors->has($k) ? '<div class="invalid-feedback d-block">'.e($errors->first($k)).'</div>' : '';
    $type = $v('type', $transaction->type?->value ?? 'income');
@endphp
<form method="POST" action="{{ $isNew ? route('fund.transactions.store') : route('fund.transactions.update', $transaction) }}" class="nh-card p-3 p-md-4" style="max-width: 700px" novalidate
      x-data="{ type: @js($type) }">
    @csrf @if (! $isNew) @method('PUT') @endif
    @if ($locked)<div class="alert alert-info">Phiếu đảo: loại, danh mục và số tiền giữ nguyên theo phiếu gốc.</div>@endif
    <div class="mb-3">
        <label class="form-label d-block">Loại</label>
        <div class="btn-group w-100" role="group">
            <input type="radio" class="btn-check" name="type" id="t-income" value="income" x-model="type" @disabled($locked)>
            <label class="btn btn-outline-success" for="t-income">Thu</label>
            <input type="radio" class="btn-check" name="type" id="t-expense" value="expense" x-model="type" @disabled($locked)>
            <label class="btn btn-outline-danger" for="t-expense">Chi</label>
        </div>
        @if ($locked)<input type="hidden" name="type" value="{{ $type }}">@endif
        {!! $fb('type') !!}
    </div>
    <div class="mb-3">
        <label class="form-label" for="category_id">Danh mục</label>
        @foreach (['income', 'expense'] as $ct)
            <select @if ($ct === 'income') id="category_id" @endif name="category_id" class="form-select {{ $err('category_id') }}" x-show="type === '{{ $ct }}'" :disabled="type !== '{{ $ct }}'" @disabled($locked)>
                @foreach ($categories->filter(fn ($c) => $c->type->value === $ct) as $c)
                    <option value="{{ $c->id }}" @selected((int) $v('category_id', $transaction->category_id) === $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        @endforeach
        @if ($locked)<input type="hidden" name="category_id" value="{{ $transaction->category_id }}">@endif
        {!! $fb('category_id') !!}
    </div>
    <div class="row g-3 mb-3">
        <div class="col-12 col-md-6"><label class="form-label" for="amount">Số tiền (VND)</label>
            <input id="amount" name="amount" inputmode="numeric" autocomplete="off" class="form-control {{ $err('amount') }}" value="{{ $v('amount', $transaction->amount) }}" placeholder="1.000.000" @readonly($locked)>{!! $fb('amount') !!}</div>
        <div class="col-12 col-md-6"><label class="form-label" for="occurred_on">Ngày phát sinh</label>
            <input id="occurred_on" type="date" name="occurred_on" max="{{ now()->toDateString() }}" class="form-control {{ $err('occurred_on') }}" value="{{ $v('occurred_on', $transaction->occurred_on?->format('Y-m-d') ?? now()->toDateString()) }}">{!! $fb('occurred_on') !!}</div>
    </div>
    <div class="mb-3"><label class="form-label" for="counterparty_name">Người nộp / người nhận</label>
        <input id="counterparty_name" name="counterparty_name" maxlength="120" class="form-control {{ $err('counterparty_name') }}" value="{{ $v('counterparty_name', $transaction->counterparty_name) }}">{!! $fb('counterparty_name') !!}</div>
    <div class="mb-3"><label class="form-label" for="description">Nội dung</label>
        <input id="description" name="description" maxlength="255" class="form-control {{ $err('description') }}" value="{{ $v('description', $transaction->description) }}">{!! $fb('description') !!}</div>
    <div class="nh-form-actions">
        <a href="{{ route('fund.transactions.index') }}" class="btn btn-light">Hủy</a>
        <button type="submit" class="btn btn-primary" data-loading>Lưu bản nháp</button>
    </div>
</form>
@endsection
