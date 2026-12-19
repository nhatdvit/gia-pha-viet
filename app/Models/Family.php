<?php

namespace App\Models;

use App\Enums\EndReason;
use App\Enums\FamilyKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Family extends Model
{
    protected $guarded = ['id', 'uuid'];

    protected static function booted(): void
    {
        static::creating(fn (self $f) => $f->uuid ??= (string) Str::uuid());
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected function casts(): array
    {
        return ['kind' => FamilyKind::class, 'end_reason' => EndReason::class];
    }

    // withTrashed: giữ nguyên quan hệ lịch sử khi một hồ sơ bị xóa mềm.
    public function husband(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'husband_id')->withTrashed();
    }

    public function wife(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'wife_id')->withTrashed();
    }

    public function children(): HasMany
    {
        return $this->hasMany(FamilyChild::class)->orderByRaw('birth_order IS NULL')->orderBy('birth_order')->orderBy('id');
    }

    /** Người còn lại trong cặp (null nếu chưa rõ). */
    public function partnerOf(Member $member): ?Member
    {
        return $this->husband_id === $member->id ? $this->wife : $this->husband;
    }

    public function yearsLabel(): ?string
    {
        if (! $this->start_year && ! $this->end_year) {
            return null;
        }

        return trim(($this->start_year ?? '?').' – '.($this->end_year ?? ''), ' –') ?: null;
    }
}
