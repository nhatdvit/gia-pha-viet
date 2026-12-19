<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Âm lịch Việt Nam (múi giờ UTC+7), thuật toán thiên văn của Hồ Ngọc Đức:
 * tính ngày sóc (trăng mới) và kinh độ Mặt Trời để xác định tháng, tháng nhuận.
 * Hợp lệ cho các năm 1800–2199.
 */
class LunarCalendar
{
    public const TZ = 7.0;

    public const MIN_YEAR = 1800;

    public const MAX_YEAR = 2199;

    /** @var array<int,int> bộ nhớ đệm: năm dương → JD ngày mùng 1 tháng 11 âm */
    private static array $month11 = [];

    /** @var array<string,int> */
    private static array $newMoon = [];

    // ------------------------------------------------------------------ API

    /** @return array{day: int, month: int, year: int, leap: bool} */
    public static function solarToLunar(int $day, int $month, int $year): array
    {
        self::assertYear($year);
        if (! checkdate($month, $day, $year)) {
            throw new InvalidArgumentException('Ngày dương lịch không tồn tại.');
        }

        $dayNumber = self::jdFromDate($day, $month, $year);
        $k = (int) floor(($dayNumber - 2415021.076998695) / 29.530588853);
        $monthStart = self::newMoonDay($k + 1);
        if ($monthStart > $dayNumber) {
            $monthStart = self::newMoonDay($k);
        }
        $a11 = self::lunarMonth11($year);
        $b11 = $a11;
        if ($a11 >= $monthStart) {
            $lunarYear = $year;
            $a11 = self::lunarMonth11($year - 1);
        } else {
            $lunarYear = $year + 1;
            $b11 = self::lunarMonth11($year + 1);
        }
        $lunarDay = $dayNumber - $monthStart + 1;
        $diff = intdiv($monthStart - $a11, 29);
        $leap = false;
        $lunarMonth = $diff + 11;
        if ($b11 - $a11 > 365) {
            $leapOffset = self::leapMonthOffset($a11);
            if ($diff >= $leapOffset) {
                $lunarMonth = $diff + 10;
                if ($diff === $leapOffset) {
                    $leap = true;
                }
            }
        }
        if ($lunarMonth > 12) {
            $lunarMonth -= 12;
        }
        if ($lunarMonth >= 11 && $diff < 4) {
            $lunarYear--;
        }

        return ['day' => $lunarDay, 'month' => $lunarMonth, 'year' => $lunarYear, 'leap' => $leap];
    }

    public static function solarToLunarDate(\DateTimeInterface $date): array
    {
        return self::solarToLunar((int) $date->format('j'), (int) $date->format('n'), (int) $date->format('Y'));
    }

    /** Ngày dương của một ngày âm; null nếu không tồn tại (tháng nhuận không có / ngày 30 của tháng thiếu). */
    public static function lunarToSolar(int $day, int $month, int $year, bool $leap = false): ?CarbonImmutable
    {
        self::assertYear($year);
        if ($day < 1 || $day > 30 || $month < 1 || $month > 12) {
            throw new InvalidArgumentException('Ngày âm lịch không hợp lệ.');
        }

        $start = self::monthStartJd($month, $year, $leap);
        if ($start === null) {
            return null;
        }
        if ($day > self::lengthFromStart($start)) {
            return null;
        }

        return self::jdToDate($start + $day - 1);
    }

    /** Số ngày (29|30) của một tháng âm; null nếu tháng đó không tồn tại. */
    public static function monthLength(int $month, int $year, bool $leap = false): ?int
    {
        $start = self::monthStartJd($month, $year, $leap);

        return $start === null ? null : self::lengthFromStart($start);
    }

    /** Năm âm lịch có tháng nhuận nào? Trả về số tháng nhuận (1–12) hoặc null. */
    public static function leapMonthOf(int $lunarYear): ?int
    {
        self::assertYear($lunarYear);
        $a11 = self::lunarMonth11($lunarYear - 1);
        $b11 = self::lunarMonth11($lunarYear);
        if ($b11 - $a11 <= 365) {
            return null;
        }
        $m = self::leapMonthOffset($a11) - 2;

        return $m < 0 ? $m + 12 : $m;
    }

    /**
     * Ngày dương của giỗ/kỷ niệm âm lịch trong một năm âm lịch, theo tục thường dùng:
     *  - ngày 30 mà tháng chỉ có 29 ngày → làm vào ngày cuối tháng;
     *  - gốc là tháng nhuận mà năm đó không có nhuận tháng ấy → làm ở tháng thường cùng số.
     */
    public static function anniversary(int $day, int $month, bool $leap, int $lunarYear): ?CarbonImmutable
    {
        if ($leap && self::leapMonthOf($lunarYear) !== $month) {
            $leap = false;
        }
        $length = self::monthLength($month, $lunarYear, $leap);
        if ($length === null) {
            return null;
        }

        return self::lunarToSolar(min($day, $length), $month, $lunarYear, $leap);
    }

    /**
     * Các lần diễn ra (ngày dương) của một ngày âm hằng năm nằm trong [from, to].
     *
     * @return list<CarbonImmutable>
     */
    public static function occurrencesBetween(int $day, int $month, bool $leap, \DateTimeInterface $from, \DateTimeInterface $to): array
    {
        $fromYear = max(self::MIN_YEAR + 1, (int) $from->format('Y') - 1);
        $toYear = min(self::MAX_YEAR - 1, (int) $to->format('Y') + 1);
        $f = CarbonImmutable::parse($from)->startOfDay();
        $t = CarbonImmutable::parse($to)->startOfDay();
        $out = [];
        for ($y = $fromYear; $y <= $toYear; $y++) {
            $d = self::anniversary($day, $month, $leap, $y);
            if ($d && $d >= $f && $d <= $t) {
                $out[] = $d;
            }
        }

        return $out;
    }

    // ------------------------------------------------------------------ Nội bộ

    private static function monthStartJd(int $month, int $year, bool $leap): ?int
    {
        if ($month < 11) {
            $a11 = self::lunarMonth11($year - 1);
            $b11 = self::lunarMonth11($year);
        } else {
            $a11 = self::lunarMonth11($year);
            $b11 = self::lunarMonth11($year + 1);
        }
        $k = (int) floor(0.5 + ($a11 - 2415021.076998695) / 29.530588853);
        $off = $month - 11;
        if ($off < 0) {
            $off += 12;
        }
        if ($b11 - $a11 > 365) {
            $leapOff = self::leapMonthOffset($a11);
            $leapMonth = $leapOff - 2;
            if ($leapMonth < 0) {
                $leapMonth += 12;
            }
            if ($leap && $month !== $leapMonth) {
                return null;
            }
            if ($leap || $off >= $leapOff) {
                $off++;
            }
        } elseif ($leap) {
            return null;
        }

        return self::newMoonDay($k + $off);
    }

    private static function lengthFromStart(int $start): int
    {
        $k = (int) floor(0.5 + ($start - 2415021.076998695) / 29.530588853);

        return self::newMoonDay($k + 1) - $start;
    }

    private static function assertYear(int $year): void
    {
        if ($year < self::MIN_YEAR || $year > self::MAX_YEAR) {
            throw new InvalidArgumentException('Năm ngoài phạm vi hỗ trợ ('.self::MIN_YEAR.'–'.self::MAX_YEAR.').');
        }
    }

    private static function jdFromDate(int $dd, int $mm, int $yy): int
    {
        $a = intdiv(14 - $mm, 12);
        $y = $yy + 4800 - $a;
        $m = $mm + 12 * $a - 3;
        $jd = $dd + intdiv(153 * $m + 2, 5) + 365 * $y + intdiv($y, 4) - intdiv($y, 100) + intdiv($y, 400) - 32045;
        if ($jd < 2299161) {
            $jd = $dd + intdiv(153 * $m + 2, 5) + 365 * $y + intdiv($y, 4) - 32083;
        }

        return $jd;
    }

    private static function jdToDate(int $jd): CarbonImmutable
    {
        if ($jd > 2299160) {
            $a = $jd + 32044;
            $b = intdiv(4 * $a + 3, 146097);
            $c = $a - intdiv($b * 146097, 4);
        } else {
            $b = 0;
            $c = $jd + 32082;
        }
        $d = intdiv(4 * $c + 3, 1461);
        $e = $c - intdiv(1461 * $d, 4);
        $m = intdiv(5 * $e + 2, 153);
        $day = $e - intdiv(153 * $m + 2, 5) + 1;
        $month = $m + 3 - 12 * intdiv($m, 10);
        $year = $b * 100 + $d - 4800 + intdiv($m, 10);

        return CarbonImmutable::create($year, $month, $day, 0, 0, 0, 'Asia/Ho_Chi_Minh');
    }

    private static function newMoon(int $k): float
    {
        $T = $k / 1236.85;
        $T2 = $T * $T;
        $T3 = $T2 * $T;
        $dr = M_PI / 180;
        $jd1 = 2415020.75933 + 29.53058868 * $k + 0.0001178 * $T2 - 0.000000155 * $T3;
        $jd1 += 0.00033 * sin((166.56 + 132.87 * $T - 0.009173 * $T2) * $dr);
        $M = 359.2242 + 29.10535608 * $k - 0.0000333 * $T2 - 0.00000347 * $T3;
        $Mpr = 306.0253 + 385.81691806 * $k + 0.0107306 * $T2 + 0.00001236 * $T3;
        $F = 21.2964 + 390.67050646 * $k - 0.0016528 * $T2 - 0.00000239 * $T3;
        $c1 = (0.1734 - 0.000393 * $T) * sin($M * $dr) + 0.0021 * sin(2 * $dr * $M);
        $c1 -= 0.4068 * sin($Mpr * $dr) - 0.0161 * sin($dr * 2 * $Mpr);
        $c1 -= 0.0004 * sin($dr * 3 * $Mpr);
        $c1 += 0.0104 * sin($dr * 2 * $F) - 0.0051 * sin($dr * ($M + $Mpr));
        $c1 -= 0.0074 * sin($dr * ($M - $Mpr)) - 0.0004 * sin($dr * (2 * $F + $M));
        $c1 -= 0.0004 * sin($dr * (2 * $F - $M)) + 0.0006 * sin($dr * (2 * $F + $Mpr));
        $c1 += 0.0010 * sin($dr * (2 * $F - $Mpr)) + 0.0005 * sin($dr * (2 * $Mpr + $M));
        $deltat = $T < -11
            ? 0.001 + 0.000839 * $T + 0.0002261 * $T2 - 0.00000845 * $T3 - 0.000000081 * $T * $T3
            : -0.000278 + 0.000265 * $T + 0.000262 * $T2;

        return $jd1 + $c1 - $deltat;
    }

    private static function sunLongitude(float $jdn): int
    {
        $T = ($jdn - 2451545.0) / 36525;
        $T2 = $T * $T;
        $dr = M_PI / 180;
        $M = 357.52910 + 35999.05030 * $T - 0.0001559 * $T2 - 0.00000048 * $T * $T2;
        $L0 = 280.46645 + 36000.76983 * $T + 0.0003032 * $T2;
        $DL = (1.914600 - 0.004817 * $T - 0.000014 * $T2) * sin($dr * $M);
        $DL += (0.019993 - 0.000101 * $T) * sin($dr * 2 * $M) + 0.000290 * sin($dr * 3 * $M);
        $L = $L0 + $DL;
        $omega = 125.04 - 1934.136 * $T;
        $L = $L - 0.00569 - 0.00478 * sin($omega * $dr);
        $L *= $dr;
        $L -= M_PI * 2 * floor($L / (M_PI * 2));

        return (int) floor($L / M_PI * 6);
    }

    private static function sunLongitudeAt(int $dayNumber): int
    {
        return self::sunLongitude($dayNumber - 0.5 - self::TZ / 24.0);
    }

    private static function newMoonDay(int $k): int
    {
        return self::$newMoon[$k] ??= (int) floor(self::newMoon($k) + 0.5 + self::TZ / 24.0);
    }

    private static function lunarMonth11(int $year): int
    {
        if (isset(self::$month11[$year])) {
            return self::$month11[$year];
        }
        $off = self::jdFromDate(31, 12, $year) - 2415021;
        $k = (int) floor($off / 29.530588853);
        $nm = self::newMoonDay($k);
        if (self::sunLongitudeAt($nm) >= 9) {
            $nm = self::newMoonDay($k - 1);
        }

        return self::$month11[$year] = $nm;
    }

    private static function leapMonthOffset(int $a11): int
    {
        $k = (int) floor(($a11 - 2415021.076998695) / 29.530588853 + 0.5);
        $i = 1;
        $arc = self::sunLongitudeAt(self::newMoonDay($k + $i));
        do {
            $last = $arc;
            $i++;
            $arc = self::sunLongitudeAt(self::newMoonDay($k + $i));
        } while ($arc !== $last && $i < 14);

        return $i - 1;
    }
}
