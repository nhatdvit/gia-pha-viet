<?php

namespace App\Models;

use App\Enums\EventRecurrence;
use App\Enums\EventType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Event extends Model
{
    use SoftDeletes;

    protected $guarded = ['id', 'uuid'];

    protected static function booted(): void
    {
        static::creating(fn (self $e) => $e->uuid ??= (string) Str::uuid());
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected function casts(): array
    {
        return [
            'type' => EventType::class,
            'recurrence' => EventRecurrence::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_deadline' => 'datetime',
            'is_lunar' => 'boolean',
            'lunar_leap' => 'boolean',
            'registration_required' => 'boolean',
        ];
    }

    public function relatedMember(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'related_member_id')->withTrashed();
    }

    public function participants(): HasMany
    {
        return $this->hasMany(EventParticipant::class);
    }

    /** Chỉ sự kiện diễn ra một lần mới đăng ký được (đăng ký không gắn với từng năm). */
    public function acceptsRegistration(): bool
    {
        return $this->registration_required && $this->recurrence === EventRecurrence::None;
    }

    public function lunarLabel(): ?string
    {
        return $this->is_lunar && $this->lunar_day ? "{$this->lunar_day}/{$this->lunar_month}".($this->lunar_leap ? ' nhuận' : '').' âm lịch' : null;
    }
}
