<?php

namespace App\Http\Controllers;

use App\Enums\EventType;
use App\Enums\ParticipantStatus;
use App\Http\Requests\EventRegistrationRequest;
use App\Http\Requests\EventRequest;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Notifications\AppNotice;
use App\Services\EventCalendarService;
use App\Services\EventService;
use App\Services\HolidayService;
use App\Services\Notifier;
use App\Support\LunarCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class EventController extends Controller
{
    public function __construct(private EventService $events, private EventCalendarService $calendar, private HolidayService $holidays) {}

    /** Danh sách sắp tới (90 ngày) gồm sự kiện và giỗ. */
    public function index()
    {
        Gate::authorize('event.view');
        $today = CarbonImmutable::today();

        return view('events.index', [
            'items' => $this->calendar->occurrences($today, $today->addDays(90))->groupBy(fn ($o) => $o['date']->format('Y-m')),
            'today' => $today,
        ]);
    }

    public function calendar(Request $request)
    {
        Gate::authorize('event.view');
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);

        $month = CarbonImmutable::createFromFormat('Y-m-d', ($request->input('month') ?: now()->format('Y-m')).'-01')->startOfDay();
        if ($month->year < 1901 || $month->year > 2198) {
            abort(404);
        }
        $gridStart = $month->startOfWeek();
        $gridEnd = $month->endOfMonth()->endOfWeek()->startOfDay();
        $byDay = $this->calendar->occurrences($gridStart, $gridEnd)->groupBy(fn ($o) => $o['date']->format('Y-m-d'));

        $weeks = [];
        $dow = ['Chủ nhật', 'Thứ hai', 'Thứ ba', 'Thứ tư', 'Thứ năm', 'Thứ sáu', 'Thứ bảy'];
        $weeks = [];
        $cardMap = [];
        $i = 0;
        for ($d = $gridStart; $d <= $gridEnd; $d = $d->addDay()) {
            $l = LunarCalendar::solarToLunar($d->day, $d->month, $d->year);
            $ymd = $d->format('Y-m-d');
            $dateLabel = $dow[$d->dayOfWeek].', '.$d->format('d/m/Y');
            $lunarFull = "{$l['day']}/{$l['month']}".($l['leap'] ? ' nhuận' : '').' âm lịch';

            $cards = [];
            $holidays = $this->holidays->on($d, $l);
            foreach ($holidays as $n => $h) {
                $official = $h['kind'] === 'official';
                $cards[] = [
                    'id' => "h-{$ymd}-{$n}", 'kind' => 'holiday', 'official' => $official, 'title' => $h['name'],
                    'label' => $official ? 'Ngày nghỉ lễ' : 'Ngày lễ, tết truyền thống',
                    'color' => $official ? '#c62828' : '#b08d4a', 'icon' => $official ? 'bi-flag-fill' : 'bi-stars',
                    'date' => $dateLabel, 'lunar' => $lunarFull, 'time' => null, 'location' => null,
                    'description' => $official ? 'Ngày nghỉ lễ theo quy định. Ngày nghỉ bù (nếu có) do Chính phủ công bố hằng năm.' : null,
                    'url' => null,
                ];
            }
            $items = $byDay->get($ymd, collect());
            foreach ($items as $n => $o) {
                $e = $o['event'];
                $m = $o['member'];
                $cards[] = [
                    'id' => "e-{$ymd}-{$n}", 'kind' => $o['kind'], 'official' => false, 'title' => $o['title'], 'label' => $o['label'],
                    'color' => $o['color'], 'icon' => $o['icon'], 'date' => $dateLabel, 'lunar' => $o['lunar'] ?: $lunarFull,
                    'time' => $o['time'], 'location' => $e?->location,
                    'description' => $e ? ($e->description ? Str::limit(strip_tags($e->description), 300) : null)
                        : 'Giỗ của '.$m->full_name.' (đời '.($m->generation ?? '—').').',
                    'url' => $e ? route('events.show', $e) : route('members.show', $m),
                ];
            }
            foreach ($cards as $c) {
                $cardMap[$c['id']] = $c;
            }

            $weeks[intdiv($i++, 7)][] = [
                'date' => $d, 'inMonth' => $d->month === $month->month,
                'lunar' => $l['day'] === 1 ? "1/{$l['month']}".($l['leap'] ? 'n' : '') : (string) $l['day'],
                'items' => $items, 'cards' => $cards,
                'holiday' => collect($holidays)->contains(fn ($h) => $h['kind'] === 'official') ? 'official' : ($holidays ? 'traditional' : null),
            ];
        }

        return view('events.calendar', ['month' => $month, 'weeks' => $weeks, 'today' => CarbonImmutable::today(), 'byDay' => $byDay, 'cardMap' => $cardMap, 'types' => EventType::cases()]);
    }

    public function create()
    {
        Gate::authorize('event.manage');

        return view('events.create');
    }

    public function store(EventRequest $request): RedirectResponse
    {
        $event = $this->events->create($request->user(), $request->payload());
        app(Notifier::class)->broadcast(new AppNotice(
            kind: 'event', title: 'Sự kiện mới: '.$event->title, body: $event->location,
            url: route('events.show', $event, false), icon: 'bi-calendar-event',
        ), $request->user());

        return redirect()->route('events.show', $event)->with('status', 'Đã tạo sự kiện.');
    }

    public function show(Request $request, Event $event)
    {
        Gate::authorize('event.view');
        $event->load('relatedMember');
        $mine = EventParticipant::where('event_id', $event->id)->where('user_id', $request->user()->id)->first();
        $admin = $request->user()->can('event.manage');

        return view('events.show', [
            'event' => $event,
            'next' => $this->calendar->nextOccurrence($event),
            'mine' => $mine,
            'seats' => $event->acceptsRegistration() ? $this->events->seatsTaken($event) : null,
            'participants' => $admin && $event->acceptsRegistration()
                ? $event->participants()->with('user:id,name')->orderBy('status')->orderBy('id')->get() : collect(),
        ]);
    }

    public function edit(Event $event)
    {
        Gate::authorize('event.manage');

        return view('events.edit', ['event' => $event->load('relatedMember')]);
    }

    public function update(EventRequest $request, Event $event): RedirectResponse
    {
        $this->events->update($request->user(), $event, $request->payload());

        return redirect()->route('events.show', $event)->with('status', 'Đã lưu sự kiện.');
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('event.manage');
        $this->events->delete($request->user(), $event);

        return redirect()->route('events.index')->with('status', 'Đã xóa sự kiện.');
    }

    public function register(EventRegistrationRequest $request, Event $event): RedirectResponse
    {
        $status = ParticipantStatus::from($request->validated('status'));
        $this->events->register($request->user(), $event, $status, (int) $request->validated('guests_count', 0), $request->validated('note'));

        return back()->with('status', 'Đã ghi nhận: '.$status->label().'.');
    }

    public function unregister(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('event.register');
        $this->events->cancel($request->user(), $event);

        return back()->with('status', 'Đã hủy đăng ký.');
    }
}
