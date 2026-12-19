@extends('layouts.app')
@section('title', 'Tài khoản – '.config('app.name'))
@section('page-title', 'Tài khoản của tôi')
@section('back', route('dashboard'))

@section('content')
<div class="row g-4" style="max-width: 920px">
    <div class="col-12">
        @php $me = auth()->user(); $avatar = $me->avatarUrl(); @endphp
        <div class="nh-card p-4 d-flex flex-wrap align-items-center gap-3">
            @if ($avatar)
                <img src="{{ $avatar }}" alt="Ảnh đại diện của bạn" width="96" height="96" class="rounded-circle border flex-shrink-0" style="width: 96px; height: 96px; object-fit: cover">
            @else
                <span class="nh-avatar-btn" style="width: 96px; height: 96px; flex-basis: 96px; font-size: 2.2rem" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($me->name), 0, 1)) }}</span>
            @endif
            <div class="flex-grow-1" style="min-width: 0; flex-basis: 220px">
                <h2 class="h6 mb-2">Ảnh đại diện</h2>
                <form method="POST" action="{{ route('profile.avatar.update') }}" enctype="multipart/form-data" class="d-flex flex-wrap gap-2">
                    @csrf @method('PUT')
                    <input type="file" name="avatar" accept="image/jpeg,image/png" style="flex: 1 1 220px; min-width: 0; width: auto" class="form-control @error('avatar') is-invalid @enderror" aria-label="Chọn ảnh đại diện" required>
                    <button class="btn btn-primary" type="submit" data-loading>Tải lên</button>
                </form>
                @error('avatar')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                <div class="form-text">Ảnh JPG hoặc PNG, tối đa 5MB.</div>
                @if ($avatar)
                    <form method="POST" action="{{ route('profile.avatar.destroy') }}" data-confirm="Xóa ảnh đại diện?" class="mt-2">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" type="submit">Xóa ảnh</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <form method="POST" action="{{ route('profile.update') }}" class="nh-card p-4" novalidate>
            @csrf @method('PUT')
            <h2 class="h6 mb-3">Thông tin</h2>
            <div class="mb-3">
                <label class="form-label" for="name">Họ và tên</label>
                <input id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', auth()->user()->name) }}" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input class="form-control" value="{{ auth()->user()->email ?: 'Chưa có' }}" disabled>
            </div>
            <div class="mb-3">
                <label class="form-label" for="phone">Số điện thoại (dùng để đăng nhập)</label>
                <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', auth()->user()->phone) }}">
                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label class="form-label" for="profile_password">Mật khẩu hiện tại <span class="text-secondary">(chỉ cần khi đổi số)</span></label>
                <input id="profile_password" type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" autocomplete="current-password">
                @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <button class="btn btn-primary" type="submit">Lưu</button>
        </form>
    </div>
    <div class="col-md-6">
        <form method="POST" action="{{ route('profile.password') }}" class="nh-card p-4" novalidate>
            @csrf @method('PUT')
            <h2 class="h6 mb-3">Đổi mật khẩu</h2>
            <div class="mb-3">
                <label class="form-label" for="current_password">Mật khẩu hiện tại</label>
                <input id="current_password" type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" autocomplete="current-password">
                @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Mật khẩu mới</label>
                <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password">
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label class="form-label" for="password_confirmation">Nhập lại mật khẩu mới</label>
                <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" autocomplete="new-password">
            </div>
            <button class="btn btn-primary" type="submit">Đổi mật khẩu</button>
        </form>
    </div>
</div>
@endsection
