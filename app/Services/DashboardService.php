<?php

namespace App\Services;

use App\Enums\MemberStatus;
use App\Models\ActivityLog;
use App\Models\Member;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class DashboardService
{
    public const CACHE_KEY = 'dashboard.member_stats';

    public function __construct(private EventCalendarService $calendar) {}

    /** Số liệu thành viên (GROUP BY trong DB, đệm 5 phút, tự xóa khi hồ sơ đổi). */
    public function memberStats(): array
    {
        return Cache::remember(self::CACHE_KEY, 300, function () {
            $byStatus = Member::query()->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');
            $byGender = Member::query()->selectRaw('gender, COUNT(*) as n')->groupBy('gender')->pluck('n', 'gender');
            $byGeneration = Member::query()->whereNotNull('generation')->selectRaw('generation, COUNT(*) as n')->groupBy('generation')->orderBy('generation')->pluck('n', 'generation');

            return [
                'total' => (int) $byStatus->sum(),
                'living' => (int) ($byStatus[MemberStatus::Living->value] ?? 0),
                'deceased' => (int) ($byStatus[MemberStatus::Deceased->value] ?? 0),
                'in_law' => Member::query()->where('is_in_law', true)->count(),
                'generations' => $byGeneration->count(),
                'gender' => $byGender->map(fn ($n) => (int) $n)->all(),
                'by_generation' => $byGeneration->map(fn ($n) => (int) $n)->all(),
            ];
        });
    }

    public function upcoming(): Collection
    {
        return $this->calendar->upcoming(30, 6);
    }

    /** Thành viên mới thêm gần đây (chỉ tên và đời). */
    public function recentMembers(int $limit = 5): Collection
    {
        return Member::query()->latest('id')->limit($limit)->get(['id', 'uuid', 'full_name', 'generation', 'created_at']);
    }

    public function recentActivity(int $limit = 8): Collection
    {
        return ActivityLog::query()->with('user:id,name')->latest('id')->limit($limit)->get();
    }
}
