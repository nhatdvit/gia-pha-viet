{{-- $member, $fullEdit (quản trị sửa đủ trường), $genders, $statuses, $privacyLevels --}}
@php
    $v = fn ($key, $default = null) => old($key, $default);
    $bd = $member->birth_date; $dd = $member->death_date;
    $bp = $member->birth_precision?->value; $dp = $member->death_precision?->value;
    $err = fn ($k) => $errors->has($k) ? 'is-invalid' : '';
@endphp

@if ($errors->any())
    <div class="alert alert-danger">Vui lòng kiểm tra lại các trường được đánh dấu đỏ.</div>
@endif

<div x-data="{ status: @js(old('status', $member->status?->value ?? 'living')) }">
@if ($fullEdit)
<h2 class="nh-section-title">Thông tin cơ bản</h2>
<div class="row g-3 mb-4">
    <div class="col-12 col-md-6">
        <label class="form-label" for="full_name">Họ và tên <span class="text-danger">*</span></label>
        <input id="full_name" name="full_name" value="{{ $v('full_name', $member->full_name) }}" class="form-control {{ $err('full_name') }}" required autocomplete="off">
        @error('full_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-6">
        <label class="form-label" for="display_name">Tên thường gọi</label>
        <input id="display_name" name="display_name" value="{{ $v('display_name', $member->display_name) }}" class="form-control {{ $err('display_name') }}" autocomplete="off">
        @error('display_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label class="form-label" for="title">Danh hiệu / chức tước <span class="text-secondary small">(hiện phía trên tên trên cây gia phả)</span></label>
        <input id="title" name="title" maxlength="100" value="{{ $v('title', $member->title) }}" class="form-control {{ $err('title') }}" placeholder="Ví dụ: Viên tử, Tri phủ, Đệ nhất tiên thí tổ" autocomplete="off">
        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-6 col-md-3">
        <label class="form-label" for="gender">Giới tính</label>
        <select id="gender" name="gender" class="form-select">
            @foreach ($genders as $g)<option value="{{ $g->value }}" @selected($v('gender', $member->gender?->value) === $g->value)>{{ $g->label() }}</option>@endforeach
        </select>
    </div>
    <div class="col-6 col-md-3">
        <label class="form-label" for="generation">Đời (thế hệ)</label>
        <input id="generation" name="generation" type="number" inputmode="numeric" min="1" max="99" value="{{ $v('generation', $member->generation) }}" class="form-control {{ $err('generation') }}">
        @error('generation')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-6">
        <label class="form-label" for="status">Tình trạng</label>
        <select id="status" name="status" class="form-select {{ $err('status') }}" x-model="status">
            @foreach ($statuses as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
        </select>
        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="is_in_law" id="is_in_law" value="1" @checked($v('is_in_law', $member->is_in_law))>
            <label class="form-check-label" for="is_in_law">Là con dâu / con rể (người ngoài họ kết hôn vào)</label>
        </div>
    </div>
</div>

<h2 class="nh-section-title">Ngày sinh <small class="fw-normal">(chỉ biết năm cũng được)</small></h2>
<div class="row g-3 mb-4">
    <div class="col-4 col-md-2"><label class="form-label" for="birth_day">Ngày</label><input id="birth_day" name="birth_day" type="number" inputmode="numeric" min="1" max="31" class="form-control" value="{{ $v('birth_day', $bp === 'day' ? $bd?->day : null) }}"></div>
    <div class="col-4 col-md-2"><label class="form-label" for="birth_month">Tháng</label><input id="birth_month" name="birth_month" type="number" inputmode="numeric" min="1" max="12" class="form-control" value="{{ $v('birth_month', in_array($bp, ['day', 'month']) ? $bd?->month : null) }}"></div>
    <div class="col-4 col-md-2">
        <label class="form-label" for="birth_year">Năm</label>
        <input id="birth_year" name="birth_year" type="number" inputmode="numeric" class="form-control {{ $err('birth_year') }}" value="{{ $v('birth_year', $bp && $bp !== 'unknown' ? $bd?->year : null) }}">
    </div>
    @error('birth_year')<div class="col-12 text-danger small mt-0">{{ $message }}</div>@enderror
    <div class="col-6 col-md-3"><label class="form-label" for="birth_lunar_day">Ngày âm lịch</label><input id="birth_lunar_day" name="birth_lunar_day" type="number" inputmode="numeric" min="1" max="30" class="form-control" value="{{ $v('birth_lunar_day', $member->birth_lunar_day) }}"></div>
    <div class="col-6 col-md-3"><label class="form-label" for="birth_lunar_month">Tháng âm lịch</label><input id="birth_lunar_month" name="birth_lunar_month" type="number" inputmode="numeric" min="1" max="12" class="form-control" value="{{ $v('birth_lunar_month', $member->birth_lunar_month) }}"></div>
</div>

<div x-show="status === 'deceased'" x-cloak>
    <h2 class="nh-section-title">Thông tin ngày mất</h2>
    <div class="row g-3 mb-4">
        <div class="col-4 col-md-2"><label class="form-label" for="death_day">Ngày</label><input id="death_day" name="death_day" type="number" inputmode="numeric" min="1" max="31" class="form-control" value="{{ $v('death_day', $dp === 'day' ? $dd?->day : null) }}"></div>
        <div class="col-4 col-md-2"><label class="form-label" for="death_month">Tháng</label><input id="death_month" name="death_month" type="number" inputmode="numeric" min="1" max="12" class="form-control" value="{{ $v('death_month', in_array($dp, ['day', 'month']) ? $dd?->month : null) }}"></div>
        <div class="col-4 col-md-2"><label class="form-label" for="death_year">Năm</label><input id="death_year" name="death_year" type="number" inputmode="numeric" class="form-control {{ $err('death_year') }}" value="{{ $v('death_year', $dp && $dp !== 'unknown' ? $dd?->year : null) }}"></div>
        @error('death_year')<div class="col-12 text-danger small mt-0">{{ $message }}</div>@enderror
        <div class="col-4 col-md-2"><label class="form-label" for="death_lunar_day">Ngày âm (giỗ)</label><input id="death_lunar_day" name="death_lunar_day" type="number" inputmode="numeric" min="1" max="30" class="form-control" value="{{ $v('death_lunar_day', $member->death_lunar_day) }}"></div>
        <div class="col-4 col-md-2"><label class="form-label" for="death_lunar_month">Tháng âm</label><input id="death_lunar_month" name="death_lunar_month" type="number" inputmode="numeric" min="1" max="12" class="form-control" value="{{ $v('death_lunar_month', $member->death_lunar_month) }}"></div>
        <div class="col-4 col-md-2 d-flex align-items-end"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="death_lunar_leap" id="death_lunar_leap" value="1" @checked($v('death_lunar_leap', $member->death_lunar_leap))><label class="form-check-label" for="death_lunar_leap">Tháng nhuận</label></div></div>
        <div class="col-12 col-md-6"><label class="form-label" for="burial_place">Nơi an táng</label><input id="burial_place" name="burial_place" class="form-control" value="{{ $v('burial_place', $member->burial_place) }}"></div>
    </div>
</div>
@else
    <div class="alert alert-info">Bạn có thể cập nhật thông tin liên hệ, tiểu sử và ảnh của chính mình. Họ tên, đời, ngày sinh… do quản trị chỉnh sửa.</div>
    <div class="mb-4">
        <label class="form-label" for="display_name">Tên thường gọi</label>
        <input id="display_name" name="display_name" value="{{ $v('display_name', $member->display_name) }}" class="form-control {{ $err('display_name') }}">
        @error('display_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
@endif

<h2 class="nh-section-title">Liên hệ & nơi ở</h2>
<div class="row g-3 mb-4">
    <div class="col-12 col-md-6"><label class="form-label" for="hometown">Quê quán</label><input id="hometown" name="hometown" class="form-control {{ $err('hometown') }}" value="{{ $v('hometown', $member->hometown) }}">@error('hometown')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-12 col-md-6"><label class="form-label" for="address">Địa chỉ hiện tại</label><input id="address" name="address" autocomplete="street-address" class="form-control {{ $err('address') }}" value="{{ $v('address', $member->address) }}">@error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-12 col-md-6"><label class="form-label" for="phone">Số điện thoại</label><input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" class="form-control {{ $err('phone') }}" value="{{ $v('phone', $member->phone) }}">@error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-12 col-md-6"><label class="form-label" for="email">Email</label><input id="email" name="email" type="email" inputmode="email" autocomplete="email" class="form-control {{ $err('email') }}" value="{{ $v('email', $member->email) }}">@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-12">
        <label class="form-label" for="privacy_level">Mức riêng tư của thông tin liên hệ</label>
        <select id="privacy_level" name="privacy_level" class="form-select">
            @foreach ($privacyLevels as $p)<option value="{{ $p->value }}" @selected($v('privacy_level', $member->privacy_level?->value) === $p->value)>{{ $p->label() }}</option>@endforeach
        </select>
        <div class="form-text">Người đã mất luôn hiển thị cho cả họ. Trẻ dưới 18 tuổi không bao giờ chia sẻ thông tin liên hệ.</div>
    </div>
</div>

<h2 class="nh-section-title">Ảnh & tiểu sử</h2>
<div class="row g-3 mb-2">
    <div class="col-12 col-md-6">
        <label class="form-label" for="avatar">Ảnh đại diện (JPG/PNG, tối đa 5MB)</label>
        <input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png" class="form-control {{ $err('avatar') }}">
        @error('avatar')<div class="invalid-feedback">{{ $message }}</div>@enderror
        @if ($member->avatar_path)
            <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="remove_avatar" id="remove_avatar" value="1"><label class="form-check-label" for="remove_avatar">Xóa ảnh hiện tại</label></div>
        @endif
    </div>
    <div class="col-12">
        <label class="form-label" for="biography">Tiểu sử</label>
        <textarea id="biography" name="biography" rows="5" class="form-control {{ $err('biography') }}">{{ $v('biography', $member->biography) }}</textarea>
        @error('biography')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
</div>