@extends('layouts.app')
@section('title', 'Sửa sự kiện – '.config('app.name'))
@section('page-title', 'Sửa sự kiện')
@section('back', route('events.index'))

@section('content')
<form method="POST" action="{{ route('events.update', $event) }}" class="nh-card p-3 p-md-4" style="max-width: 900px" novalidate>
    @csrf @method('PUT')
    @include('events._form')
    <div class="nh-form-actions">
        <a href="{{ route('events.index') }}" class="btn btn-light">Hủy</a>
        <button type="submit" class="btn btn-primary" data-loading>Lưu thay đổi</button>
    </div>
</form>
@endsection
