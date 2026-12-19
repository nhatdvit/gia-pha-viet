@extends('layouts.guest')
@section('title', 'Đăng nhập – '.config('app.name'))
@section('heading', 'Đăng nhập')
@section('lead', 'Trang riêng tư dành cho con cháu trong họ.')

@section('content')
<form method="POST" action="{{ route('login') }}" novalidate>
    @csrf
    <div class="mb-3">
        <label for="email" class="form-label">Số điện thoại hoặc email</label>
        <input id="email" type="text" autocapitalize="none" spellcheck="false" placeholder="0912345678 hoặc ten@email.com" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus autocomplete="username">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3">
        <label for="password" class="form-label">Mật khẩu</label>
        <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
        <label class="form-check-label" for="remember">Ghi nhớ đăng nhập</label>
    </div>
    <button class="btn btn-primary w-100" type="submit">Đăng nhập</button>
    <div class="text-center mt-3"><a href="{{ route('password.request') }}">Quên mật khẩu?</a></div>
</form>
@endsection
