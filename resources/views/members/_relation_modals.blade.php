@php
    $relationOptions = \App\Enums\ChildRelation::cases();
    $defaultRole = $member->gender->value === 'female' ? 'wife' : 'husband';
@endphp

{{-- Thêm vợ/chồng --}}
<div class="modal fade" id="spouseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-fullscreen-sm-down">
        <form method="POST" action="{{ route('relations.spouse', $member) }}" class="modal-content" novalidate>
            @csrf
            <input type="hidden" name="_form" value="relation">
            <div class="modal-header"><h2 class="modal-title h5">Thêm vợ/chồng cho {{ $member->full_name }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="sp-role">{{ $member->full_name }} là</label>
                    <select id="sp-role" name="role" class="form-select">
                        <option value="husband" @selected($defaultRole === 'husband')>Chồng (người được thêm là vợ)</option>
                        <option value="wife" @selected($defaultRole === 'wife')>Vợ (người được thêm là chồng)</option>
                    </select>
                </div>
                <x-person-picker name="spouse_uuid" :exclude="$member->uuid" :allow-new="true" :allow-unknown="true" label="Chọn vợ/chồng" uid="sp">
                    <x-slot:new>
                        <div class="mb-3"><label class="form-label" for="sp-name">Họ và tên</label><input id="sp-name" name="new_full_name" class="form-control" autocomplete="off"></div>
                        <div class="mb-3"><label class="form-label" for="sp-year">Năm sinh (nếu biết)</label><input id="sp-year" name="new_birth_year" type="number" inputmode="numeric" class="form-control"></div>
                    </x-slot:new>
                </x-person-picker>
                <hr>
                <div class="row g-2">
                    <div class="col-12"><label class="form-label" for="sp-kind">Hình thức</label>
                        <select id="sp-kind" name="kind" class="form-select">@foreach (\App\Enums\FamilyKind::cases() as $k)<option value="{{ $k->value }}">{{ $k->label() }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="form-label" for="sp-start">Từ năm</label><input id="sp-start" name="start_year" type="number" inputmode="numeric" class="form-control"></div>
                    <div class="col-6"><label class="form-label" for="sp-end">Đến năm</label><input id="sp-end" name="end_year" type="number" inputmode="numeric" class="form-control"></div>
                    <div class="col-12"><label class="form-label" for="sp-reason">Kết thúc do</label>
                        <select id="sp-reason" name="end_reason" class="form-select"><option value="">Còn hiệu lực</option>@foreach (\App\Enums\EndReason::cases() as $r)<option value="{{ $r->value }}">{{ $r->label() }}</option>@endforeach</select></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button><button type="submit" class="btn btn-primary" data-loading>Thêm</button></div>
        </form>
    </div>
</div>

{{-- Thêm con (đích form và tiêu đề đặt theo nút mở) --}}
<div class="modal fade" id="childModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-fullscreen-sm-down">
        <form method="POST" action="#" data-dynamic-action class="modal-content" novalidate>
            @csrf
            <input type="hidden" name="_form" value="relation">
            <div class="modal-header"><h2 class="modal-title h5" data-modal-title>Thêm con</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
            <div class="modal-body">
                <x-person-picker name="child_uuid" :exclude="$member->uuid" :allow-new="true" label="Chọn con" uid="ch">
                    <x-slot:new>
                        <div class="mb-3"><label class="form-label" for="ch-name">Họ và tên</label><input id="ch-name" name="new_full_name" class="form-control" autocomplete="off"></div>
                        <div class="row g-2 mb-3">
                            <div class="col-6"><label class="form-label" for="ch-gender">Giới tính</label>
                                <select id="ch-gender" name="new_gender" class="form-select">@foreach (\App\Enums\Gender::cases() as $g)<option value="{{ $g->value }}">{{ $g->label() }}</option>@endforeach</select></div>
                            <div class="col-6"><label class="form-label" for="ch-year">Năm sinh</label><input id="ch-year" name="new_birth_year" type="number" inputmode="numeric" class="form-control"></div>
                        </div>
                    </x-slot:new>
                </x-person-picker>
                <hr>
                <label class="form-label" for="ch-rel">Quan hệ</label>
                <select id="ch-rel" name="relation" class="form-select">@foreach ($relationOptions as $r)<option value="{{ $r->value }}">{{ $r->label() }}</option>@endforeach</select>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button><button type="submit" class="btn btn-primary" data-loading>Thêm con</button></div>
        </form>
    </div>
</div>

{{-- Thêm cha mẹ cho người này --}}
<div class="modal fade" id="parentsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-fullscreen-sm-down">
        <form method="POST" action="{{ route('relations.parents', $member) }}" class="modal-content" novalidate>
            @csrf
            <input type="hidden" name="_form" value="relation">
            <div class="modal-header"><h2 class="modal-title h5">Thêm cha mẹ cho {{ $member->full_name }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
            <div class="modal-body">
                <p class="text-secondary small">Chọn cha và/hoặc mẹ đã có trong gia phả. Chưa có trong danh sách? Hãy thêm họ ở mục Thành viên trước, hoặc dùng "Thêm con" từ hồ sơ của cha/mẹ.</p>
                <div class="mb-3"><x-person-picker name="father_uuid" :exclude="$member->uuid" label="Cha" uid="fa" /></div>
                <div class="mb-3"><x-person-picker name="mother_uuid" :exclude="$member->uuid" label="Mẹ" uid="mo" /></div>
                <label class="form-label" for="pa-rel">Quan hệ</label>
                <select id="pa-rel" name="relation" class="form-select">@foreach ($relationOptions as $r)<option value="{{ $r->value }}">{{ $r->label() }}</option>@endforeach</select>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button><button type="submit" class="btn btn-primary" data-loading>Thêm</button></div>
        </form>
    </div>
</div>