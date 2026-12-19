@extends('layouts.guest')
@section('title', 'Quên mật khẩu – '.config('app.name'))
@section('heading', 'Quên mật khẩu')
@section('lead', 'Nhập email để nhận liên kết đặt lại mật khẩu. Nếu bạn dùng số điện thoại, hãy nhờ quản trị cấp đường dẫn.')

@section('content')
<form method="POST" action="{{ route('password.email') }}" novalidate>
    @csrf
    <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <button class="btn btn-primary w-100" type="submit">Gửi liên kết</button>
    <div class="text-center mt-3"><a href="{{ route('login') }}">Quay lại đăng nhập</a></div>
</form>
@endsection
