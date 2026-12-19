<?php

namespace App\Models;

use App\Enums\DatePrecision;
use App\Enums\Gender;
use App\Enums\MemberStatus;
use App\Enums\PrivacyLevel;
use App\Services\DashboardService;
use App\Support\PartialDate;
use App\Support\VietnameseText;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Member extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = ['id', 'uuid', 'search_name'];

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
        static::saving(fn (self $m) => $m->search_name = VietnameseText::normalize($m->full_name.' '.$m->display_name));
        // Số liệu tổng quan được đệm ngắn hạn; mọi thay đổi hồ sơ làm đệm mất hiệu lực.
        static::saved(fn () => Cache::forget(DashboardService::CACHE_KEY));
        static::deleted(fn () => Cache::forget(DashboardService::CACHE_KEY));
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'status' => MemberStatus::class,
            'privacy_level' => PrivacyLevel::class,
            'birth_date' => 'date',
            'death_date' => 'date',
            'birth_precision' => DatePrecision::class,
            'death_precision' => DatePrecision::class,
            'is_in_law' => 'boolean',
            'death_lunar_leap' => 'boolean',
        ];
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function birthLabel(bool $full = true): string
    {
        // Không đủ quyền: chỉ hiện năm.
        if (! $full && $this->birth_date) {
            return PartialDate::format($this->birth_date, DatePrecision::Year);
        }

        return PartialDate::format($this->birth_date, $this->birth_precision);
    }

    public function deathLabel(): string
    {
        return PartialDate::format($this->death_date, $this->death_precision);
    }

    /** Dưới 18 tuổi (theo năm sinh; không biết năm sinh = không coi là trẻ em). */
    public function isMinor(): bool
    {
        if (! $this->birth_date || $this->status === MemberStatus::Deceased) {
            return false;
        }

        return $this->birth_date->year > now()->year - 18
            || ($this->birth_precision === DatePrecision::Day && $this->birth_date->diffInYears(now()) < 18);
    }

    public function initial(): string
    {
        return mb_strtoupper(mb_substr(trim($this->display_name ?: $this->full_name), 0, 1));
    }
}
