@extends('layouts.app')
@section('title', 'Danh mục quỹ – '.config('app.name'))
@section('page-title', 'Danh mục quỹ')
@section('back', route('fund.index'))

@section('content')
@include('fund._tabs')
@error('category')<div class="alert alert-danger">{{ $message }}</div>@enderror

<form method="POST" action="{{ route('fund.categories.store') }}" class="nh-card p-3 mb-3" novalidate>
    @csrf
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-5"><label class="form-label small mb-1" for="name">Tên danh mục mới</label>
            <input id="name" name="name" maxlength="100" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}">@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-6 col-md-4"><label class="form-label small mb-1" for="type">Loại</label>
            <select id="type" name="type" class="form-select @error('type') is-invalid @enderror"><option value="income" @selected(old('type') === 'income')>Thu</option><option value="expense" @selected(old('type') === 'expense')>Chi</option></select></div>
        <div class="col-6 col-md-3"><button class="btn btn-primary w-100" type="submit" data-loading><i class="bi bi-plus-lg me-1"></i>Thêm</button></div>
    </div>
</form>

<div class="nh-card p-2 p-md-3">
    <table class="table nh-table-stack align-middle mb-0">
        <thead><tr><th>Loại</th><th>Tên</th><th>Hiện</th><th class="text-end">Số phiếu</th><th></th></tr></thead>
        <tbody>
        @foreach ($categories as $c)
            <tr>
                <td data-label="Loại"><span class="badge {{ $c->type->value === 'income' ? 'text-bg-success' : 'text-bg-danger' }}">{{ $c->type->label() }}</span></td>
                <td data-label="Tên" class="nh-title"><input form="f{{ $c->id }}" name="name" maxlength="100" class="form-control form-control-sm" value="{{ $c->name }}" aria-label="Tên danh mục"></td>
                <td data-label="Hiện"><div class="form-check form-switch m-0"><input type="hidden" form="f{{ $c->id }}" name="is_active" value="0"><input form="f{{ $c->id }}" class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" @checked($c->is_active) aria-label="Cho phép dùng"></div></td>
                <td data-label="Số phiếu" class="text-end">{{ $c->transactions_count }}</td>
                <td class="nh-actions">
                    <button form="f{{ $c->id }}" class="btn btn-sm btn-outline-primary" type="submit">Lưu</button>
                    @if ($c->transactions_count === 0)
                        <button form="d{{ $c->id }}" class="btn btn-sm btn-outline-danger" type="submit">Xóa</button>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @foreach ($categories as $c)
        <form id="f{{ $c->id }}" method="POST" action="{{ route('fund.categories.update', $c) }}">@csrf @method('PUT')</form>
    @endforeach
    @foreach ($categories->where('transactions_count', 0) as $c)
        <form id="d{{ $c->id }}" method="POST" action="{{ route('fund.categories.destroy', $c) }}" data-confirm="Xóa danh mục “{{ $c->name }}”?">@csrf @method('DELETE')</form>
    @endforeach
</div>
<p class="small text-secondary mt-2">Danh mục đã có giao dịch chỉ ẩn được (không xóa). Danh mục ẩn không còn hiện khi ghi thu/chi mới nhưng phiếu cũ vẫn giữ nguyên.</p>
@endsection
