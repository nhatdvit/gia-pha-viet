@extends('layouts.guest')
@section('title', 'Đặt mật khẩu mới – '.config('app.name'))
@section('heading', 'Đặt mật khẩu mới')
@section('lead', 'Cho tài khoản '.$user->name.' ('.$user->contact().').')

@section('content')
<form method="POST" action="{{ request()->fullUrl() }}" novalidate>
    @csrf
    <div class="mb-3">
        <label for="password" class="form-label">Mật khẩu mới</label>
        <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autofocus autocomplete="new-password">
        <div class="form-text">Tối thiểu 8 ký tự, gồm chữ và số.</div>
        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3">
        <label for="password_confirmation" class="form-label">Nhập lại mật khẩu</label>
        <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
    </div>
    <button class="btn btn-primary w-100" type="submit">Lưu mật khẩu</button>
</form>
@endsection
