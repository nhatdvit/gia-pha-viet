<?php

namespace App\Services;

use App\Support\LunarCalendar;
use Carbon\CarbonImmutable;

/**
 * Ngày lễ, tết của Việt Nam (dương lịch + âm lịch) để hiển thị trên lịch.
 *  - official: ngày nghỉ lễ theo Bộ luật Lao động.
 *  - traditional: ngày lễ/tết truyền thống, ngày kỷ niệm (không nghỉ).
 * Ngày nghỉ bù và ngày nghỉ thêm do Chính phủ công bố từng năm không được tính ở đây.
 */
class HolidayService
{
    /** @var array<string, array{0: string, 1: string}> "d/m" dương → [tên, loại] */
    private const SOLAR = [
        '1/1' => ['Tết Dương lịch', 'official'],
        '30/4' => ['Ngày Giải phóng miền Nam', 'official'],
        '1/5' => ['Quốc tế Lao động', 'official'],
        '2/9' => ['Quốc khánh', 'official'],
        '8/3' => ['Quốc tế Phụ nữ', 'traditional'],
        '1/6' => ['Quốc tế Thiếu nhi', 'traditional'],
        '27/7' => ['Ngày Thương binh – Liệt sĩ', 'traditional'],
        '20/10' => ['Ngày Phụ nữ Việt Nam', 'traditional'],
        '20/11' => ['Ngày Nhà giáo Việt Nam', 'traditional'],
        '25/12' => ['Lễ Giáng sinh', 'traditional'],
    ];

    /** @var array<string, array{0: string, 1: string}> "d/m" âm (không nhuận) → [tên, loại] */
    private const LUNAR = [
        '1/1' => ['Mùng 1 Tết Nguyên đán', 'official'],
        '2/1' => ['Mùng 2 Tết', 'official'],
        '3/1' => ['Mùng 3 Tết', 'official'],
        '4/1' => ['Mùng 4 Tết', 'official'],
        '15/1' => ['Rằm tháng Giêng (Tết Nguyên tiêu)', 'traditional'],
        '3/3' => ['Tết Hàn thực', 'traditional'],
        '10/3' => ['Giỗ Tổ Hùng Vương', 'official'],
        '5/5' => ['Tết Đoan ngọ', 'traditional'],
        '15/7' => ['Lễ Vu lan', 'traditional'],
        '15/8' => ['Tết Trung thu', 'traditional'],
        '23/12' => ['Ông Công, Ông Táo', 'traditional'],
    ];

    /**
     * @param  array{day: int, month: int, leap: bool}|null  $lunar  nếu đã tính sẵn âm lịch của ngày này
     * @return list<array{name: string, kind: string}>
     */
    public function on(CarbonImmutable $date, ?array $lunar = null): array
    {
        $out = [];
        if ($s = self::SOLAR["{$date->day}/{$date->month}"] ?? null) {
            $out[] = ['name' => $s[0], 'kind' => $s[1]];
        }

        $lunar ??= LunarCalendar::solarToLunar($date->day, $date->month, $date->year);
        if (! $lunar['leap'] && ($l = self::LUNAR["{$lunar['day']}/{$lunar['month']}"] ?? null)) {
            $out[] = ['name' => $l[0], 'kind' => $l[1]];
        }

        // Giao thừa: ngày cuối tháng Chạp (29 hoặc 30 âm lịch), ngay trước mùng 1 tháng Giêng.
        if ($lunar['month'] === 12 && $lunar['day'] >= 29 && ! $lunar['leap'] && $date->year < 2198) {
            $next = $date->addDay();
            $n = LunarCalendar::solarToLunar($next->day, $next->month, $next->year);
            if ($n['day'] === 1 && $n['month'] === 1) {
                $out[] = ['name' => 'Giao thừa (30 Tết)', 'kind' => 'official'];
            }
        }

        return $out;
    }
}
