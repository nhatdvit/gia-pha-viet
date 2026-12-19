@extends('layouts.guest')
@section('title', 'Nhận lời mời – '.config('app.name'))
@section('heading', 'Nhận lời mời')
@section('lead', 'Tạo tài khoản cho '.$invitation->contact().' (vai trò '.$invitation->role->label().').')

@section('content')
<form method="POST" action="{{ route('invitations.accept', $token) }}" novalidate>
    @csrf
    <div class="mb-3">
        <label for="name" class="form-label">Họ và tên</label>
        <input id="name" type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required autofocus autocomplete="name">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3">
        <label for="password" class="form-label">Mật khẩu</label>
        <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
        <div class="form-text">Tối thiểu 8 ký tự, gồm chữ và số.</div>
        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3">
        <label for="password_confirmation" class="form-label">Nhập lại mật khẩu</label>
        <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
    </div>
    <button class="btn btn-primary w-100" type="submit">Tạo tài khoản</button>
</form>
@endsection
