<?php

namespace Tests\Unit;

use App\Support\LunarCalendar as L;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LunarCalendarTest extends TestCase
{
    /** Đối chiếu với lịch âm Việt Nam đã công bố: [dương d,m,y] → [âm d,m,y,nhuận]. */
    public static function knownDates(): array
    {
        return [
            'Tết 2020' => [[25, 1, 2020], [1, 1, 2020, false]],
            'Tết 2021' => [[12, 2, 2021], [1, 1, 2021, false]],
            'Tết 2022' => [[1, 2, 2022], [1, 1, 2022, false]],
            'Tết 2023' => [[22, 1, 2023], [1, 1, 2023, false]],
            'Tết 2024' => [[10, 2, 2024], [1, 1, 2024, false]],
            'Tết 2025' => [[29, 1, 2025], [1, 1, 2025, false]],
            'Tết 2026' => [[17, 2, 2026], [1, 1, 2026, false]],
            'nhuận tháng 2/2023' => [[22, 3, 2023], [1, 2, 2023, true]],
            'nhuận tháng 4/2020' => [[23, 5, 2020], [1, 4, 2020, true]],
            'nhuận tháng 6/2025' => [[25, 7, 2025], [1, 6, 2025, true]],
            'Trung thu 2024' => [[17, 9, 2024], [15, 8, 2024, false]],
            'Giỗ Tổ 2024' => [[18, 4, 2024], [10, 3, 2024, false]],
            'Giỗ Tổ 2025' => [[7, 4, 2025], [10, 3, 2025, false]],
            'giao thừa trước Tết 2024' => [[9, 2, 2024], [30, 12, 2023, false]],
            'đầu năm 2000' => [[1, 1, 2000], [25, 11, 1999, false]],
        ];
    }

    #[DataProvider('knownDates')]
    public function test_solar_to_lunar_matches_published_calendar(array $solar, array $lunar): void
    {
        $r = L::solarToLunar(...$solar);
        $this->assertSame($lunar, [$r['day'], $r['month'], $r['year'], $r['leap']]);
    }

    #[DataProvider('knownDates')]
    public function test_lunar_to_solar_is_the_inverse(array $solar, array $lunar): void
    {
        $d = L::lunarToSolar($lunar[0], $lunar[1], $lunar[2], $lunar[3]);
        $this->assertSame(sprintf('%04d-%02d-%02d', $solar[2], $solar[1], $solar[0]), $d->format('Y-m-d'));
    }

    public function test_round_trip_for_every_day_between_1990_and_2040(): void
    {
        $d = CarbonImmutable::create(1990, 1, 1);
        $end = CarbonImmutable::create(2040, 12, 31);
        for (; $d <= $end; $d = $d->addDay()) {
            $l = L::solarToLunar($d->day, $d->month, $d->year);
            $back = L::lunarToSolar($l['day'], $l['month'], $l['year'], $l['leap']);
            $this->assertNotNull($back, $d->toDateString());
            $this->assertSame($d->toDateString(), $back->toDateString());
        }
    }

    public function test_leap_months_of_known_years(): void
    {
        $this->assertSame(2, L::leapMonthOf(2023));
        $this->assertSame(4, L::leapMonthOf(2020));
        $this->assertSame(6, L::leapMonthOf(2025));
        $this->assertNull(L::leapMonthOf(2024));
        $this->assertNull(L::leapMonthOf(2026));
    }

    public function test_non_existent_leap_month_and_day_30_of_short_month(): void
    {
        $this->assertNull(L::lunarToSolar(1, 2, 2024, true));       // 2024 không nhuận tháng 2
        $this->assertNull(L::lunarToSolar(1, 5, 2023, true));       // 2023 nhuận tháng 2, không phải 5
        $this->assertSame(29, L::monthLength(2, 2025));              // tháng 2 năm 2025 thiếu
        $this->assertNull(L::lunarToSolar(30, 2, 2025));
        $this->assertNotNull(L::lunarToSolar(29, 2, 2025));
        $this->assertSame(30, L::monthLength(1, 2025));
    }

    public function test_anniversary_on_day_30_falls_back_to_last_day_of_a_short_month(): void
    {
        // Tháng 2 năm 2025 chỉ có 29 ngày: giỗ ngày 30 làm vào 29.
        $d = L::anniversary(30, 2, false, 2025);
        $this->assertSame('2025-03-28', $d->format('Y-m-d'));
        $l = L::solarToLunar($d->day, $d->month, $d->year);
        $this->assertSame([29, 2], [$l['day'], $l['month']]);

        // Tháng đủ thì giữ nguyên ngày 30.
        $full = L::anniversary(30, 1, false, 2025);
        $this->assertSame(30, L::solarToLunar($full->day, $full->month, $full->year)['day']);
    }

    public function test_anniversary_in_leap_month_only_on_leap_years_otherwise_regular_month(): void
    {
        // Mất tháng 4 nhuận: năm 2020 (có nhuận 4) → tháng nhuận; năm 2021 → tháng 4 thường.
        $leapYear = L::anniversary(10, 4, true, 2020);
        $this->assertTrue(L::solarToLunar($leapYear->day, $leapYear->month, $leapYear->year)['leap']);

        $other = L::anniversary(10, 4, true, 2021);
        $l = L::solarToLunar($other->day, $other->month, $other->year);
        $this->assertSame([10, 4, false], [$l['day'], $l['month'], $l['leap']]);

        // Mất tháng 4 thường: năm có nhuận 4 vẫn làm ở tháng 4 thường (không phải nhuận).
        $regular = L::anniversary(10, 4, false, 2020);
        $this->assertFalse(L::solarToLunar($regular->day, $regular->month, $regular->year)['leap']);
        $this->assertLessThan($leapYear, $regular);
    }

    public function test_occurrences_between_covers_year_boundaries(): void
    {
        // 29 tháng Chạp rơi vào đầu tháng 2 dương lịch hoặc cuối tháng 1; 1/1 âm lịch có thể là tháng 1 hoặc 2.
        $from = CarbonImmutable::create(2026, 1, 1);
        $to = CarbonImmutable::create(2026, 12, 31);
        $list = L::occurrencesBetween(1, 1, false, $from, $to);
        $this->assertCount(1, $list);
        $this->assertSame('2026-02-17', $list[0]->format('Y-m-d'));

        // Khoảng vắt qua hai năm âm lịch: 15/11 xuất hiện trong dương lịch Dec 2025 và Dec 2026.
        $two = L::occurrencesBetween(15, 11, false, CarbonImmutable::create(2025, 1, 1), CarbonImmutable::create(2026, 12, 31));
        $this->assertCount(2, $two);
    }

    public function test_input_validation(): void
    {
        $this->expectException(InvalidArgumentException::class);
        L::solarToLunar(31, 2, 2024);
    }

    public function test_year_range_is_enforced(): void
    {
        $this->expectException(InvalidArgumentException::class);
        L::solarToLunar(1, 1, 1700);
    }

    public function test_invalid_lunar_input_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        L::lunarToSolar(31, 1, 2024);
    }
}
