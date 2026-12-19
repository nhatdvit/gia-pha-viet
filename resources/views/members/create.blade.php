@extends('layouts.app')
@section('title', 'Thêm thành viên – '.config('app.name'))
@section('page-title', 'Thêm thành viên')
@section('back', route('members.index'))

@section('content')
<form method="POST" action="{{ route('members.store') }}" enctype="multipart/form-data" class="nh-card p-3 p-md-4" style="max-width: 900px" novalidate>
    @csrf
    @include('members._form')
    <div class="nh-form-actions">
        <a href="{{ route('members.index') }}" class="btn btn-light">Hủy</a>
        <button type="submit" class="btn btn-primary" data-loading>Lưu thành viên</button>
    </div>
</form>
@endsection