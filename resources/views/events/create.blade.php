@extends('layouts.app')
@section('title', 'Thêm sự kiện – '.config('app.name'))
@section('page-title', 'Thêm sự kiện')
@section('back', route('events.index'))

@section('content')
@php $event = new \App\Models\Event; @endphp
<form method="POST" action="{{ route('events.store') }}" class="nh-card p-3 p-md-4" style="max-width: 900px" novalidate>
    @csrf 
    @include('events._form')
    <div class="nh-form-actions">
        <a href="{{ route('events.index') }}" class="btn btn-light">Hủy</a>
        <button type="submit" class="btn btn-primary" data-loading>Lưu sự kiện</button>
    </div>
</form>
@endsection
