{{-- $member, $families, $parentLinks, $siblings --}}
@php
    $manage = auth()->user()->can('member.manage');
    $link = fn ($m) => $m ? ($m->trashed() ? '<span class="text-secondary">'.e($m->full_name).' (đã xóa)</span>' : '<a href="'.route('members.show', $m).'">'.e($m->full_name).'</a>') : '<span class="text-secondary">Chưa rõ</span>';
    $relationError = old('_form') === 'relation' && $errors->any();
@endphp

<div class="col-12" id="relations">
    <div class="nh-card p-3 p-md-4">
        <div class="d-flex justify-content-between align-items-center gap-2 mb-3 flex-wrap">
            <h3 class="nh-section-title mb-0 flex-grow-1 border-0">Gia đình & quan hệ</h3>
            @if ($manage)
                <div class="d-flex gap-2 flex-wrap">
                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#parentsModal"><i class="bi bi-people me-1"></i>Thêm cha mẹ</button>
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#spouseModal"><i class="bi bi-heart me-1"></i>Thêm vợ/chồng</button>
                </div>
            @endif
        </div>

        @if ($relationError)
            <div class="alert alert-danger">@foreach ($errors->all() as $message)<div>{{ $message }}</div>@endforeach</div>
        @endif
        @if (session('warnings'))
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <strong>Lưu ý:</strong>
                @foreach (session('warnings') as $w)<div>{{ $w }}</div>@endforeach
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
            </div>
        @endif

        <h4 class="h6 text-secondary">Cha mẹ</h4>
        @forelse ($parentLinks as $pl)
            <div class="d-flex justify-content-between align-items-center gap-2 py-2 border-bottom">
                <div>
                    Cha: {!! $link($pl->family->husband) !!} · Mẹ: {!! $link($pl->family->wife) !!}
                    @if ($pl->relation->value !== 'biological')<span class="badge text-bg-light border ms-1">{{ $pl->relation->label() }}</span>@endif
                </div>
                @if ($manage)
                    <form method="POST" action="{{ route('relations.child.remove', [$pl->family, $member]) }}" data-confirm="Gỡ {{ $member->full_name }} khỏi gia đình cha mẹ này?">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Gỡ liên kết cha mẹ"><i class="bi bi-x-lg"></i></button>
                    </form>
                @endif
            </div>
        @empty
            <p class="text-secondary mb-2">Chưa có thông tin cha mẹ.</p>
        @endforelse

        <h4 class="h6 text-secondary mt-4">Vợ/chồng và con</h4>
        @forelse ($families as $family)
            @php $partner = $family->partnerOf($member); @endphp
            <div class="border rounded p-3 mb-3 bg-white">
                <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                    <div>
                        <div class="fw-semibold">{{ $family->husband_id === $member->id ? 'Vợ' : 'Chồng' }}: {!! $link($partner) !!}</div>
                        <div class="small text-secondary">
                            {{ $family->kind->label() }}@if ($family->yearsLabel()) · {{ $family->yearsLabel() }}@endif
                            @if ($family->end_reason) · {{ $family->end_reason->label() }}@endif
                            @if ($families->count() > 1) · Lần {{ $loop->iteration }}@endif
                        </div>
                        @if ($family->note)<div class="small">{{ $family->note }}</div>@endif
                    </div>
                    @if ($manage)
                        <div class="d-flex gap-1 flex-wrap">
                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#childModal"
                                    data-action="{{ route('relations.child', $family) }}" data-title="Thêm con{{ $partner ? ' của '.$member->full_name.' và '.$partner->full_name : '' }}"><i class="bi bi-plus-lg me-1"></i>Thêm con</button>
                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#editFamily{{ $family->id }}" aria-label="Sửa"><i class="bi bi-pencil"></i></button>
                            <form method="POST" action="{{ route('families.destroy', $family) }}" data-confirm="Xóa gia đình này? Các liên kết vợ/chồng và con sẽ bị gỡ, hồ sơ thành viên vẫn được giữ.">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Xóa gia đình"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    @endif
                </div>

                @if ($manage)
                <div class="collapse mt-3" id="editFamily{{ $family->id }}">
                    <form method="POST" action="{{ route('families.update', $family) }}" class="row g-2 border-top pt-3" novalidate>
                        @csrf @method('PUT')
                        <input type="hidden" name="_form" value="relation">
                        <div class="col-12 col-md-4"><label class="form-label small mb-1">Hình thức</label>
                            <select name="kind" class="form-select">@foreach (\App\Enums\FamilyKind::cases() as $k)<option value="{{ $k->value }}" @selected($family->kind === $k)>{{ $k->label() }}</option>@endforeach</select></div>
                        <div class="col-6 col-md-4"><label class="form-label small mb-1">Từ năm</label><input name="start_year" type="number" inputmode="numeric" class="form-control" value="{{ $family->start_year }}"></div>
                        <div class="col-6 col-md-4"><label class="form-label small mb-1">Đến năm</label><input name="end_year" type="number" inputmode="numeric" class="form-control" value="{{ $family->end_year }}"></div>
                        <div class="col-12 col-md-6"><label class="form-label small mb-1">Kết thúc do</label>
                            <select name="end_reason" class="form-select"><option value="">Còn hiệu lực</option>@foreach (\App\Enums\EndReason::cases() as $r)<option value="{{ $r->value }}" @selected($family->end_reason === $r)>{{ $r->label() }}</option>@endforeach</select></div>
                        <div class="col-12 col-md-6"><label class="form-label small mb-1">Ghi chú</label><input name="note" maxlength="255" class="form-control" value="{{ $family->note }}"></div>
                        <div class="col-12 text-end"><button class="btn btn-primary" type="submit">Lưu</button></div>
                    </form>
                </div>
                @endif

                <div class="mt-3">
                    @forelse ($family->children as $fc)
                        <div class="d-flex justify-content-between align-items-center gap-2 py-2 {{ $loop->last ? '' : 'border-bottom' }}">
                            <div class="d-flex align-items-center gap-2">
                                <x-avatar :member="$fc->child" :size="36" />
                                <div>{!! $link($fc->child) !!}
                                    <small class="text-secondary d-block">{{ $fc->child->gender->label() }}@if ($fc->child->birth_date) · {{ $fc->child->birthLabel(false) }}@endif
                                        @if ($fc->relation->value !== 'biological') · <span class="badge text-bg-light border">{{ $fc->relation->label() }}</span>@endif</small>
                                </div>
                            </div>
                            @if ($manage)
                                <form method="POST" action="{{ route('relations.child.remove', [$family, $fc->child]) }}" data-confirm="Gỡ {{ $fc->child->full_name }} khỏi danh sách con?">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Gỡ con"><i class="bi bi-x-lg"></i></button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="text-secondary small mb-0">Chưa có con.</p>
                    @endforelse
                </div>
            </div>
        @empty
            <p class="text-secondary mb-2">Chưa có thông tin vợ/chồng hoặc con.</p>
        @endforelse

        @if ($siblings->isNotEmpty())
            <h4 class="h6 text-secondary mt-4">Anh chị em</h4>
            <div class="d-flex flex-wrap gap-2">
                @foreach ($siblings as $s)
                    <span class="badge text-bg-light border fw-normal fs-6">{!! $link($s->child) !!}@if ($s->relation->value !== 'biological') <small>({{ $s->relation->label() }})</small>@endif</span>
                @endforeach
            </div>
        @endif
    </div>
</div>

@if ($manage)
    @include('members._relation_modals')
@endif