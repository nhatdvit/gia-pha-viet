@props(['name', 'exclude' => '', 'allowNew' => false, 'allowUnknown' => false, 'label' => 'Chọn người', 'uid' => 'pp'])
{{-- Chọn một thành viên có sẵn (tìm không dấu). Tùy chọn: tạo mới nhanh (slot "new") hoặc "chưa rõ". Gửi `mode` + `$name` (uuid). --}}
<div x-data="personPicker({ url: @js(route('members.search')), exclude: @js($exclude) })">
    @if ($allowNew || $allowUnknown)
        <div class="btn-group w-100 mb-3" role="group" aria-label="Cách chọn">
            <input type="radio" class="btn-check" name="mode" value="existing" id="{{ $uid }}-existing" x-model="mode">
            <label class="btn btn-outline-primary" for="{{ $uid }}-existing">Có sẵn</label>
            @if ($allowNew)
                <input type="radio" class="btn-check" name="mode" value="new" id="{{ $uid }}-new" x-model="mode">
                <label class="btn btn-outline-primary" for="{{ $uid }}-new">Tạo mới</label>
            @endif
            @if ($allowUnknown)
                <input type="radio" class="btn-check" name="mode" value="unknown" id="{{ $uid }}-unknown" x-model="mode">
                <label class="btn btn-outline-primary" for="{{ $uid }}-unknown">Chưa rõ</label>
            @endif
        </div>
    @else
        <input type="hidden" name="mode" value="existing">
    @endif

    <div x-show="mode === 'existing'">
        <label class="form-label" for="{{ $uid }}-q">{{ $label }}</label>
        <input type="hidden" name="{{ $name }}" :value="picked ? picked.uuid : ''">

        <template x-if="picked">
            <div class="d-flex align-items-center justify-content-between gap-2 border rounded p-2 bg-white">
                <span><strong x-text="picked.name"></strong>
                    <small class="text-secondary d-block" x-text="[picked.gender, picked.generation ? 'Đời ' + picked.generation : null, picked.birth !== '—' ? picked.birth : null].filter(Boolean).join(' · ')"></small></span>
                <button type="button" class="btn btn-sm btn-outline-secondary" @click="picked = null">Đổi</button>
            </div>
        </template>

        <div x-show="!picked">
            <input id="{{ $uid }}-q" type="search" class="form-control" placeholder="Gõ tên để tìm (không cần dấu)" autocomplete="off" x-model="q" @input="search()">
            <div class="list-group mt-1" x-show="results.length" x-cloak>
                <template x-for="p in results" :key="p.uuid">
                    <button type="button" class="list-group-item list-group-item-action py-3" @click="pick(p)">
                        <strong x-text="p.name"></strong>
                        <small class="text-secondary d-block" x-text="[p.gender, p.generation ? 'Đời ' + p.generation : null, p.birth !== '—' ? p.birth : null].filter(Boolean).join(' · ')"></small>
                    </button>
                </template>
            </div>
            <div class="form-text" x-show="loading" x-cloak>Đang tìm...</div>
            <div class="form-text" x-show="searched && !results.length && !loading" x-cloak>Không thấy ai.@if ($allowNew) Hãy chọn "Tạo mới".@endif</div>
        </div>
    </div>

    @if ($allowNew)
        <div x-show="mode === 'new'" x-cloak>{{ $new ?? '' }}</div>
    @endif
    @if ($allowUnknown)
        <p class="text-secondary mb-0" x-show="mode === 'unknown'" x-cloak>Chưa rõ vợ/chồng: gia đình chỉ ghi nhận một người (ví dụ cha biết, mẹ không rõ).</p>
    @endif
</div>