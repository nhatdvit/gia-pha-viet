@extends('layouts.guest')
@section('title', 'Lời mời không hợp lệ – '.config('app.name'))
@section('heading', 'Lời mời không hợp lệ')
@section('lead', 'Liên kết đã được dùng, đã hết hạn hoặc bị thu hồi. Hãy nhờ quản trị gửi lại lời mời.')

@section('content')
<a href="{{ route('login') }}" class="btn btn-outline-primary w-100">Về trang đăng nhập</a>
@endsection
