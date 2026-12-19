{{-- $o: một lần diễn ra từ EventCalendarService --}}
@php
    $href = $o['event'] ? route('events.show', $o['event']) : route('members.show', $o['member']);
    $weekdays = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];
@endphp
<a href="{{ $href }}" class="nh-event-row text-decoration-none">
    <div class="nh-event-date {{ $o['kind'] === 'memorial' ? 'is-memorial' : '' }}">
        <span class="d">{{ $o['date']->day }}</span>
        <span class="w">{{ $weekdays[$o['date']->dayOfWeek] }}</span>
    </div>
    <div class="flex-grow-1 min-w-0">
        <div class="fw-semibold text-body">{{ $o['title'] }}</div>
        <div class="small text-secondary">
            <i class="bi {{ $o['icon'] }} me-1"></i>{{ $o['label'] }}
            @if ($o['time']) · {{ $o['time'] }}@endif
            @if ($o['lunar']) · {{ $o['lunar'] }}@endif
            @if (($o['event']->location ?? null)) · {{ $o['event']->location }}@endif
        </div>
    </div>
    <i class="bi bi-chevron-right text-secondary"></i>
</a>
