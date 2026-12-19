@extends('layouts.app')
@section('title', 'Người dùng – '.config('app.name'))
@section('page-title', 'Người dùng')

@section('content')
@if ($errors->has('user') || $errors->has('role'))
    <div class="alert alert-danger">{{ $errors->first('user') ?: $errors->first('role') }}</div>
@endif

@if ($share = session('share_link'))
<div class="alert alert-success" x-data="{ copied: false }">
    <div class="fw-semibold mb-1">{{ $share['label'] }} cho {{ $share['for'] }}</div>
    <div class="input-group">
        <input type="text" class="form-control" readonly value="{{ $share['url'] }}" aria-label="{{ $share['label'] }}" x-ref="link" @focus="$el.select()">
        <button type="button" class="btn btn-primary" @click="$refs.link.select(); navigator.clipboard ? navigator.clipboard.writeText($refs.link.value) : document.execCommand('copy'); copied = true" x-text="copied ? 'Đã sao chép' : 'Sao chép'">Sao chép</button>
    </div>
    <div class="small mt-1">Gửi riêng cho đúng người qua Zalo hoặc tin nhắn. Đường dẫn chỉ hiện một lần ở đây và chỉ dùng được một lần.</div>
</div>
@endif

<div class="nh-card p-3 p-md-4 mb-4">
    <h2 class="h6 mb-3">Mời người dùng mới</h2>
    <form method="POST" action="{{ route('users.invite') }}" class="row g-2 align-items-start" novalidate>
        @csrf
        <div class="col-md-6">
            <input type="text" name="email" value="{{ old('email') }}" placeholder="Số điện thoại hoặc email" aria-label="Số điện thoại hoặc email" autocapitalize="none" class="form-control @error('email') is-invalid @enderror" required>
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-3">
            <select name="role" class="form-select" aria-label="Vai trò">
                @foreach ($roles as $role)
                    <option value="{{ $role->value }}" @selected(old('role', 'member') === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3"><button class="btn btn-primary w-100" type="submit">Mời</button></div>
    </form>
</div>

@if ($invitations->isNotEmpty())
<div class="nh-card p-3 p-md-4 mb-4">
    <h2 class="h6 mb-3">Lời mời đang chờ</h2>
    <div>
        <table class="table align-middle mb-0 nh-table-stack">
            <thead><tr><th>Liên hệ</th><th>Vai trò</th><th>Hết hạn</th><th></th></tr></thead>
            <tbody>
            @foreach ($invitations as $invitation)
                <tr>
                    <td class="nh-title" data-label="Liên hệ">{{ $invitation->contact() }}</td>
                    <td data-label="Vai trò">{{ $invitation->role->label() }}</td>
                    <td data-label="Hết hạn">{{ $invitation->expires_at->format('H:i d/m/Y') }}</td>
                    <td class="text-end nh-actions">
                        <form method="POST" action="{{ route('invitations.revoke', $invitation) }}" data-confirm="Thu hồi lời mời gửi tới {{ $invitation->contact() }}?">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" type="submit">Thu hồi</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<div class="nh-card p-3 p-md-4">
    <h2 class="h6 mb-3">Tài khoản ({{ $users->total() }})</h2>
    <div>
        <table class="table align-middle mb-0 nh-table-stack nh-users">
            <thead><tr><th>Người dùng</th><th>Vai trò</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
            <tbody>
            @foreach ($users as $u)
                @php($isSelf = $u->is(auth()->user()))
                <tr>
                    <td class="nh-title">
                        <div>
                            <div class="fw-semibold">{{ $u->name }} @if ($isSelf)<span class="badge text-bg-light border">Bạn</span>@endif</div>
                            @foreach (array_filter([$u->phone, $u->email]) as $contact)
                                <div class="nh-users__contact">{{ $contact }}</div>
                            @endforeach
                        </div>
                    </td>
                    <td data-label="Vai trò">
                        @if ($isSelf)
                            {{ $u->role->label() }}
                        @else
                            <form method="POST" action="{{ route('users.role', $u) }}">
                                @csrf @method('PATCH')
                                <select name="role" class="form-select form-select-sm nh-users__role" aria-label="Vai trò của {{ $u->name }}" data-autosubmit>
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->value }}" @selected($u->role === $role)>{{ $role->label() }}</option>
                                    @endforeach
                                </select>
                            </form>
                        @endif
                    </td>
                    <td data-label="Trạng thái">
                        <div>
                            <span class="badge {{ $u->isActive() ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $u->status->label() }}</span>
                            <div class="nh-users__login">{{ $u->last_login_at ? 'Đăng nhập '.$u->last_login_at->format('H:i d/m/Y') : 'Chưa đăng nhập' }}</div>
                        </div>
                    </td>
                    <td @class(['text-end', 'nh-actions' => ! $isSelf, 'd-none d-md-table-cell' => $isSelf])>
                        @unless ($isSelf)
                            <div class="nh-users__actions">
                                @if ($u->isActive())
                                    <form method="POST" action="{{ route('users.password-link', $u) }}" data-confirm="Tạo đường dẫn đặt mật khẩu mới cho {{ $u->name }}?">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-secondary" type="submit">Cấp lại mật khẩu</button>
                                    </form>
                                    <form method="POST" action="{{ route('users.disable', $u) }}" data-confirm="Vô hiệu hóa tài khoản {{ $u->name }}? Người này sẽ không đăng nhập được nữa.">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Vô hiệu</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('users.enable', $u) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-primary" type="submit">Kích hoạt</button>
                                    </form>
                                @endif
                            </div>
                        @endunless
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $users->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
