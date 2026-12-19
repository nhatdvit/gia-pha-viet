@extends('layouts.app')
@section('title', 'Lịch tháng – '.config('app.name'))
@section('page-title', 'Lịch tháng')
@section('back', route('events.index'))

@section('content')
@php
    $prev = $month->subMonth()->format('Y-m');
    $next = $month->addMonth()->format('Y-m');
    $heads = ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'];
    $monthItems = $byDay->filter(fn ($v, $k) => str_starts_with($k, $month->format('Y-m')));
@endphp
<div class="d-flex justify-content-between align-items-center mb-3 gap-2">
    <div class="nh-segment flex-grow-1" role="tablist" aria-label="Chế độ xem">
        <a href="{{ route('events.index') }}" class=""><i class="bi bi-list-ul"></i>Sắp tới</a>
        <a href="{{ route('events.calendar') }}" class="active"><i class="bi bi-calendar3"></i>Lịch tháng</a>
    </div>
    @can('event.manage')
        <x-page-action :href="route('events.create')" label="Thêm sự kiện" />
    @endcan
</div>

@php
    $days = [];
    foreach ($weeks as $w) { foreach ($w as $c) { if ($c['cards']) { $days[$c['date']->format('Y-m-d')] = ['label' => $c['cards'][0]['date'], 'ids' => array_column($c['cards'], 'id')]; } } }
    $selDefault = $today->format('Y-m') === $month->format('Y-m') ? $today->format('Y-m-d') : $month->startOfMonth()->format('Y-m-d');
    $dow = ['Chủ nhật', 'Thứ hai', 'Thứ ba', 'Thứ tư', 'Thứ năm', 'Thứ sáu', 'Thứ bảy'];
@endphp
<div x-data="{
        cards: @js($cardMap), days: @js($days), sel: '{{ $selDefault }}', card: null, day: null,
        show(id) { this.card = this.cards[id]; this.focusClose(); },
        showDay(ymd) { this.card = null; this.day = ymd; this.focusClose(); },
        close() { this.card = null; this.day = null; },
        focusClose() { document.body.classList.add('overflow-hidden'); this.$nextTick(() => this.$refs.close && this.$refs.close.focus()); },
        get open() { return !!(this.card || this.day); },
     }"
     x-effect="if (!open) document.body.classList.remove('overflow-hidden')"
     @keydown.escape.window="close()">

<div class="d-flex align-items-center justify-content-between mb-2">
    <a class="btn btn-light border" href="{{ route('events.calendar', ['month' => $prev]) }}" aria-label="Tháng trước"><i class="bi bi-chevron-left"></i></a>
    <h2 class="h5 mb-0 text-center">Tháng {{ $month->month }}/{{ $month->year }}
        <a class="small ms-2" href="{{ route('events.calendar') }}">Hôm nay</a></h2>
    <a class="btn btn-light border" href="{{ route('events.calendar', ['month' => $next]) }}" aria-label="Tháng sau"><i class="bi bi-chevron-right"></i></a>
</div>

{{-- Lưới tháng: tablet trở lên --}}
<div class="nh-card nh-cal d-none d-md-block">
    <div class="nh-cal-head">@foreach ($heads as $h)<div class="{{ $h === 'CN' ? 'is-sun' : '' }}">{{ $h }}</div>@endforeach</div>
    @foreach ($weeks as $week)
        <div class="nh-cal-week">
            @foreach ($week as $cell)
                @php $ymd = $cell['date']->format('Y-m-d'); @endphp
                <div class="nh-cal-cell {{ $cell['inMonth'] ? '' : 'is-out' }} {{ $cell['date']->equalTo($today) ? 'is-today' : '' }} {{ $cell['holiday'] ? 'is-holiday-'.$cell['holiday'] : '' }} {{ $cell['date']->dayOfWeek === 0 ? 'is-sun' : '' }}">
                    <div class="d-flex justify-content-between"><span class="sd">{{ $cell['date']->day }}</span><span class="ld">{{ $cell['lunar'] }}</span></div>
                    @foreach (array_slice($cell['cards'], 0, 3) as $c)
                        <button type="button" class="nh-cal-ev {{ $c['kind'] === 'holiday' ? 'is-holiday' : '' }}" style="--c: {{ $c['color'] }}" @click="show('{{ $c['id'] }}')" title="{{ $c['title'] }}">{{ $c['title'] }}</button>
                    @endforeach
                    @if (count($cell['cards']) > 3)<button type="button" class="nh-cal-more" @click="showDay('{{ $ymd }}')">+{{ count($cell['cards']) - 3 }} nữa</button>@endif
                </div>
            @endforeach
        </div>
    @endforeach
</div>

{{-- Mobile: lưới thu gọn + danh sách ngày đang chọn --}}
<div class="d-md-none">
    <div class="nh-card nh-mcal p-2 mb-3">
        <div class="nh-mcal__head">@foreach ($heads as $h)<div class="{{ $h === 'CN' ? 'is-sun' : '' }}">{{ $h }}</div>@endforeach</div>
        @foreach ($weeks as $week)
            <div class="nh-mcal__week">
                @foreach ($week as $cell)
                    @php $ymd = $cell['date']->format('Y-m-d'); @endphp
                    <button type="button" class="nh-mcal__cell {{ $cell['inMonth'] ? '' : 'is-out' }} {{ $cell['date']->equalTo($today) ? 'is-today' : '' }} {{ $cell['holiday'] ? 'is-holiday-'.$cell['holiday'] : '' }} {{ $cell['date']->dayOfWeek === 0 ? 'is-sun' : '' }}"
                            :class="{ 'is-sel': sel === '{{ $ymd }}' }" @click="sel = '{{ $ymd }}'"
                            aria-label="{{ $cell['date']->format('d/m/Y') }}{{ $cell['cards'] ? ', '.collect($cell['cards'])->pluck('title')->implode(', ') : '' }}">
                        <span class="sd">{{ $cell['date']->day }}</span>
                        <span class="ld">{{ $cell['lunar'] }}</span>
                        <span class="dots">@foreach (array_slice($cell['cards'], 0, 3) as $c)<i style="--c: {{ $c['color'] }}"></i>@endforeach</span>
                    </button>
                @endforeach
            </div>
        @endforeach
    </div>

    @foreach ($weeks as $week)
        @foreach ($week as $cell)
            @php $ymd = $cell['date']->format('Y-m-d'); @endphp
            <div x-show="sel === '{{ $ymd }}'" x-cloak>
                <h2 class="nh-list-title">{{ $dow[$cell['date']->dayOfWeek] }}, {{ $cell['date']->format('d/m/Y') }}@if ($cell['lunar']) · âm {{ $cell['lunar'] }}@endif</h2>
                @if (! $cell['cards'])
                    <div class="nh-card p-3 text-secondary text-center">Không có sự kiện trong ngày này.</div>
                @else
                    <div class="nh-list">
                        @foreach ($cell['cards'] as $c)
                            <button type="button" class="nh-list__row nh-evrow w-100 border-0 text-start" style="--c: {{ $c['color'] }}" @click="show('{{ $c['id'] }}')">
                                <span class="nh-evrow__bar"></span>
                                <span class="nh-list__main">
                                    <span class="nh-list__title">{{ $c['title'] }}</span>
                                    <span class="nh-list__sub"><i class="bi {{ $c['icon'] }} me-1" style="color: {{ $c['color'] }}"></i>{{ $c['label'] }}@if ($c['time']) · {{ $c['time'] }}@endif</span>
                                </span>
                                <i class="bi bi-chevron-right nh-list__chev"></i>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        @endforeach
    @endforeach
</div>

{{-- Chú giải màu --}}
<div class="nh-legend mt-3">
    <span><i style="--c: #c62828"></i>Nghỉ lễ</span>
    <span><i style="--c: #b08d4a"></i>Lễ, tết truyền thống</span>
    @foreach ($types as $t)<span><i style="--c: {{ $t->color() }}"></i>{{ $t->label() }}</span>@endforeach
</div>

{{-- Popup chi tiết (bottom sheet trên mobile, hộp thoại trên desktop) --}}
<div class="nh-popup" x-show="open" x-cloak x-transition.opacity.duration.150ms @click.self="close()" role="dialog" aria-modal="true" aria-label="Chi tiết">
    <div class="nh-popup__panel" x-show="open" x-transition>
        <template x-if="card">
            <div :style="'--c:' + card.color">
                <div class="nh-popup__bar"></div>
                <div class="nh-popup__body">
                    <div class="d-flex align-items-start gap-2">
                        <span class="nh-popup__icon"><i class="bi" :class="card.icon"></i></span>
                        <div class="flex-grow-1 min-w-0">
                            <span class="nh-popup__tag" x-text="card.label"></span>
                            <h2 class="h5 mt-1 mb-0" x-text="card.title"></h2>
                        </div>
                        <button type="button" class="btn-close" aria-label="Đóng" x-ref="close" @click="close()"></button>
                    </div>
                    <dl class="nh-popup__meta">
                        <div><dt><i class="bi bi-calendar3"></i></dt><dd><span x-text="card.date"></span><template x-if="card.time"><span> · <span x-text="card.time"></span></span></template><small class="d-block text-secondary" x-show="card.lunar" x-text="card.lunar"></small></dd></div>
                        <div x-show="card.location"><dt><i class="bi bi-geo-alt"></i></dt><dd x-text="card.location"></dd></div>
                        <div x-show="card.description"><dt><i class="bi bi-card-text"></i></dt><dd x-text="card.description"></dd></div>
                    </dl>
                    <div class="d-flex gap-2 mt-3">
                        <button type="button" class="btn btn-light flex-fill" @click="close()">Đóng</button>
                        <a class="btn btn-primary flex-fill" :href="card.url" x-show="card.url">Xem chi tiết</a>
                    </div>
                </div>
            </div>
        </template>
        <template x-if="day && !card">
            <div class="nh-popup__body">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <h2 class="h5 mb-0 flex-grow-1" x-text="days[day].label"></h2>
                    <button type="button" class="btn-close" aria-label="Đóng" x-ref="close" @click="close()"></button>
                </div>
                <div class="nh-list">
                    <template x-for="id in days[day].ids" :key="id">
                        <button type="button" class="nh-list__row nh-evrow w-100 border-0 text-start" :style="'--c:' + cards[id].color" @click="show(id)">
                            <span class="nh-evrow__bar"></span>
                            <span class="nh-list__main"><span class="nh-list__title" x-text="cards[id].title"></span><span class="nh-list__sub" x-text="cards[id].label"></span></span>
                            <i class="bi bi-chevron-right nh-list__chev"></i>
                        </button>
                    </template>
                </div>
            </div>
        </template>
    </div>
</div>
</div>
@endsection
