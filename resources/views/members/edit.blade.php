@extends('layouts.app')
@section('title', 'Sửa '.$member->full_name.' – '.config('app.name'))
@section('page-title', 'Sửa hồ sơ')
@section('back', route('members.show', $member))

@section('content')
<form method="POST" action="{{ route('members.update', $member) }}" enctype="multipart/form-data" class="nh-card p-3 p-md-4" style="max-width: 900px" novalidate>
    @csrf @method('PUT')
    @include('members._form')
    <div class="nh-form-actions">
        <a href="{{ route('members.show', $member) }}" class="btn btn-light">Hủy</a>
        <button type="submit" class="btn btn-primary" data-loading>Lưu thay đổi</button>
    </div>
</form>
@endsection