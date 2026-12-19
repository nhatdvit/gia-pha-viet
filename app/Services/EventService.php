<?php

namespace App\Services;

use App\Enums\EventRecurrence;
use App\Enums\ParticipantStatus;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\LunarCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventService
{
    public function create(User $actor, array $data): Event
    {
        $event = new Event($this->prepare($data));
        $event->created_by = $event->updated_by = $actor->id;
        $event->save();

        ActivityLogger::log('event.created', $event, [], ['title' => $event->title, 'type' => $event->type->value], $actor->id);

        return $event;
    }

    public function update(User $actor, Event $event, array $data): Event
    {
        $event->fill($this->prepare($data));
        $event->updated_by = $actor->id;
        $changes = $event->getDirty();
        unset($changes['updated_by']);

        if ($changes) {
            $old = array_intersect_key($event->getOriginal(), $changes);
            $event->save();
            $norm = fn ($a) => array_map(fn ($v) => $v instanceof \BackedEnum ? $v->value : ($v instanceof \DateTimeInterface ? $v->format('Y-m-d H:i') : $v), $a);
            ActivityLogger::log('event.updated', $event, $norm($old), $norm($changes), $actor->id);
        }

        return $event;
    }

    public function delete(User $actor, Event $event): void
    {
        $event->delete();
        ActivityLogger::log('event.deleted', $event, ['title' => $event->title], [], $actor->id);
    }

    /** Đăng ký / đổi trạng thái tham gia. Chặn khi hết hạn, đã diễn ra, hết chỗ. */
    public function register(User $user, Event $event, ParticipantStatus $status, int $guests, ?string $note): EventParticipant
    {
        if (! $event->acceptsRegistration()) {
            throw $this->error('Sự kiện này không nhận đăng ký.');
        }
        $now = CarbonImmutable::now();
        if ($event->starts_at <= $now) {
            throw $this->error('Sự kiện đã diễn ra.');
        }
        if ($event->registration_deadline && $event->registration_deadline < $now) {
            throw $this->error('Đã hết hạn đăng ký.');
        }

        return DB::transaction(function () use ($user, $event, $status, $guests, $note) {
            // Khóa dòng sự kiện để hai người đăng ký cùng lúc không vượt sức chứa.
            Event::query()->whereKey($event->id)->lockForUpdate()->first();

            if ($status === ParticipantStatus::Going && $event->capacity) {
                $taken = (int) EventParticipant::query()
                    ->where('event_id', $event->id)->where('status', ParticipantStatus::Going->value)->where('user_id', '!=', $user->id)
                    ->selectRaw('COALESCE(SUM(1 + guests_count), 0) as total')->value('total');
                if ($taken + 1 + $guests > $event->capacity) {
                    throw $this->error('Không đủ chỗ: còn '.max(0, $event->capacity - $taken).' chỗ.');
                }
            }

            return EventParticipant::updateOrCreate(
                ['event_id' => $event->id, 'user_id' => $user->id],
                ['status' => $status, 'guests_count' => $status === ParticipantStatus::Going ? $guests : 0, 'note' => $note],
            );
        });
    }

    public function cancel(User $user, Event $event): void
    {
        EventParticipant::where('event_id', $event->id)->where('user_id', $user->id)->delete();
    }

    /** Số chỗ đã giữ (người + khách đi cùng) của những người "sẽ tham gia". */
    public function seatsTaken(Event $event): int
    {
        return (int) EventParticipant::query()->where('event_id', $event->id)->where('status', ParticipantStatus::Going->value)
            ->selectRaw('COALESCE(SUM(1 + guests_count), 0) as total')->value('total');
    }

    // ------------------------------------------------------------------ Nội bộ

    /** Chuẩn hóa dữ liệu form: ngày âm → starts_at; sự kiện âm lịch luôn lặp hằng năm. */
    private function prepare(array $data): array
    {
        $time = ($data['time'] ?? null) ?: '00:00';

        if (($data['date_mode'] ?? 'solar') === 'lunar') {
            $today = CarbonImmutable::today();
            $first = collect(LunarCalendar::occurrencesBetween((int) $data['lunar_day'], (int) $data['lunar_month'], (bool) ($data['lunar_leap'] ?? false), $today, $today->addYears(2)))->first() ?? $today;
            $data += ['is_lunar' => true];
            $data['recurrence'] = EventRecurrence::YearlyLunar->value;
            $data['starts_at'] = $first->format('Y-m-d').' '.$time;
            $data['ends_at'] = null;
            $data['registration_required'] = false;
        } else {
            $data['is_lunar'] = false;
            $data['lunar_day'] = $data['lunar_month'] = null;
            $data['lunar_leap'] = false;
            $data['starts_at'] = $data['date'].' '.$time;
            $data['ends_at'] = ! empty($data['end_time']) ? $data['date'].' '.$data['end_time'] : null;
            if (($data['recurrence'] ?? 'none') !== 'none') {
                $data['registration_required'] = false;
            }
        }

        if (empty($data['registration_required'])) {
            $data['registration_required'] = false;
            $data['capacity'] = null;
            $data['registration_deadline'] = null;
        }

        return collect($data)->only([
            'type', 'title', 'description', 'location', 'starts_at', 'ends_at', 'is_lunar', 'lunar_day', 'lunar_month', 'lunar_leap',
            'recurrence', 'related_member_id', 'registration_required', 'capacity', 'registration_deadline',
        ])->map(fn ($v) => $v === '' ? null : $v)->all();
    }

    private function error(string $message): ValidationException
    {
        return ValidationException::withMessages(['registration' => $message]);
    }
}
