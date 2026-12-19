<?php

namespace App\Services;

use App\Enums\EventRecurrence;
use App\Enums\EventType;
use App\Enums\MemberStatus;
use App\Models\Event;
use App\Models\Member;
use App\Support\LunarCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Gộp sự kiện (một lần / hằng năm dương / hằng năm âm) và giỗ tự sinh từ ngày mất của thành viên
 * thành danh sách "lần diễn ra" trong một khoảng ngày.
 */
class EventCalendarService
{
    /**
     * @return Collection<int, array{date: CarbonImmutable, time: ?string, kind: string, title: string, label: string, icon: string, event: ?Event, member: ?Member, lunar: ?string}>
     */
    public function occurrences(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $from = $from->startOfDay();
        $to = $to->startOfDay();

        return $this->eventOccurrences($from, $to)
            ->merge($this->memorialOccurrences($from, $to))
            ->sortBy(fn ($o) => $o['date']->format('Y-m-d').' '.($o['time'] ?? '00:00').' '.$o['title'])
            ->values();
    }

    public function upcoming(int $days = 30, int $limit = 8): Collection
    {
        $today = CarbonImmutable::today();

        return $this->occurrences($today, $today->addDays($days))->take($limit);
    }

    /** Lần diễn ra kế tiếp (từ hôm nay) của một sự kiện, hoặc null. */
    public function nextOccurrence(Event $event): ?CarbonImmutable
    {
        $today = CarbonImmutable::today();

        return $this->datesOf($event, $today, $today->addYears(2))[0] ?? null;
    }

    /** Giỗ kế tiếp của một thành viên (ngày dương), hoặc null nếu chưa có ngày giỗ. */
    public function nextMemorial(Member $member): ?CarbonImmutable
    {
        $today = CarbonImmutable::today();
        $lunar = $this->memorialLunar($member);
        if (! $lunar) {
            return null;
        }

        return $this->memorialDates($member, $lunar, $today, $today->addYears(2))[0] ?? null;
    }

    /** [ngày, tháng, nhuận] âm lịch của ngày mất: nhập tay, hoặc suy từ ngày mất dương nếu biết đủ ngày. */
    public function memorialLunar(Member $member): ?array
    {
        if ($member->death_lunar_day && $member->death_lunar_month) {
            return [(int) $member->death_lunar_day, (int) $member->death_lunar_month, (bool) $member->death_lunar_leap];
        }
        if ($member->death_date && $member->death_precision?->value === 'day') {
            $l = LunarCalendar::solarToLunarDate($member->death_date);

            return [$l['day'], $l['month'], $l['leap']];
        }

        return null;
    }

    // ------------------------------------------------------------------ Nội bộ

    private function eventOccurrences(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $events = Event::query()
            ->where(fn ($q) => $q
                ->where('recurrence', '!=', EventRecurrence::None->value)
                ->orWhereBetween('starts_at', [$from->startOfDay(), $to->endOfDay()]))
            ->get();

        return $events->flatMap(fn (Event $e) => collect($this->datesOf($e, $from, $to))->map(fn (CarbonImmutable $date) => [
            'date' => $date,
            'time' => $e->starts_at->format('H:i') === '00:00' ? null : $e->starts_at->format('H:i'),
            'kind' => 'event',
            'title' => $e->title,
            'label' => $e->type->label(),
            'icon' => $e->type->icon(),
            'color' => $e->type->color(),
            'event' => $e,
            'member' => null,
            'lunar' => $e->lunarLabel(),
        ]));
    }

    /** @return list<CarbonImmutable> */
    private function datesOf(Event $e, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $start = CarbonImmutable::parse($e->starts_at->format('Y-m-d'));

        return match ($e->recurrence) {
            EventRecurrence::None => $start >= $from && $start <= $to ? [$start] : [],
            EventRecurrence::YearlySolar => $this->solarYearly($start, $from, $to),
            EventRecurrence::YearlyLunar => $e->lunar_day && $e->lunar_month
                ? LunarCalendar::occurrencesBetween($e->lunar_day, $e->lunar_month, $e->lunar_leap, $from, $to)
                : [],
        };
    }

    /** @return list<CarbonImmutable> */
    private function solarYearly(CarbonImmutable $start, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $out = [];
        for ($y = $from->year; $y <= $to->year; $y++) {
            // 29/2 ở năm thường → 28/2
            $day = min($start->day, CarbonImmutable::create($y, $start->month, 1)->daysInMonth);
            $d = CarbonImmutable::create($y, $start->month, $day);
            if ($d >= $start && $d >= $from && $d <= $to) {
                $out[] = $d;
            }
        }

        return $out;
    }

    private function memorialOccurrences(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        // Thành viên đã có sự kiện "giỗ" riêng (hằng năm âm lịch) thì không tự sinh trùng.
        $covered = Event::query()->where('type', EventType::MemberMemorial->value)->whereNotNull('related_member_id')
            ->where('recurrence', EventRecurrence::YearlyLunar->value)->pluck('related_member_id')->all();

        $members = Member::query()
            ->where('status', MemberStatus::Deceased->value)
            ->whereNotIn('id', $covered ?: [0])
            ->where(fn ($q) => $q
                ->whereNotNull('death_lunar_day')
                ->orWhere('death_precision', 'day'))
            ->get(['id', 'uuid', 'full_name', 'display_name', 'death_date', 'death_precision', 'death_lunar_day', 'death_lunar_month', 'death_lunar_leap']);

        $out = collect();
        foreach ($members as $member) {
            $lunar = $this->memorialLunar($member);
            if (! $lunar) {
                continue;
            }
            foreach ($this->memorialDates($member, $lunar, $from, $to) as $date) {
                $out->push([
                    'date' => $date, 'time' => null, 'kind' => 'memorial',
                    'title' => 'Giỗ '.$member->full_name, 'label' => EventType::MemberMemorial->label(), 'icon' => EventType::MemberMemorial->icon(), 'color' => EventType::MemberMemorial->color(),
                    'event' => null, 'member' => $member,
                    'lunar' => "{$lunar[0]}/{$lunar[1]}".($lunar[2] ? ' nhuận' : '').' âm lịch',
                ]);
            }
        }

        return $out;
    }

    /** @return list<CarbonImmutable> ngày giỗ trong khoảng, chỉ từ sau ngày mất. */
    private function memorialDates(Member $member, array $lunar, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $dates = LunarCalendar::occurrencesBetween($lunar[0], $lunar[1], $lunar[2], $from, $to);
        if ($member->death_date) {
            $died = CarbonImmutable::parse($member->death_date->format('Y-m-d'));
            $dates = array_values(array_filter($dates, fn ($d) => $d > $died));
        }

        return $dates;
    }
}
