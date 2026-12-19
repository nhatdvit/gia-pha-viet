<?php

namespace App\Support;

use App\Enums\DatePrecision;
use Carbon\CarbonInterface;

/**
 * Ngày không đầy đủ: gia phả thường chỉ biết năm hoặc tháng/năm.
 * Lưu: DATE (ngày thiếu = 01) + precision.
 */
class PartialDate
{
    /** @return array{0: ?string, 1: DatePrecision} [Y-m-d|null, precision] */
    public static function fromParts(?int $day, ?int $month, ?int $year): array
    {
        if (! $year) {
            return [null, DatePrecision::Unknown];
        }
        if ($month && $day) {
            return [sprintf('%04d-%02d-%02d', $year, $month, $day), DatePrecision::Day];
        }
        if ($month) {
            return [sprintf('%04d-%02d-01', $year, $month), DatePrecision::Month];
        }

        return [sprintf('%04d-01-01', $year), DatePrecision::Year];
    }

    /** Các phần hợp lệ? Trả về thông báo lỗi hoặc null. */
    public static function validate(?int $day, ?int $month, ?int $year): ?string
    {
        if (($day || $month) && ! $year) {
            return 'Cần nhập năm.';
        }
        if ($day && ! $month) {
            return 'Cần nhập tháng khi đã nhập ngày.';
        }
        if (! $year) {
            return null;
        }
        if ($year < 1000 || $year > (int) now()->year) {
            return 'Năm không hợp lệ.';
        }
        if ($month && ($month < 1 || $month > 12)) {
            return 'Tháng không hợp lệ.';
        }
        if ($day && ! checkdate($month, $day, $year)) {
            return 'Ngày không tồn tại.';
        }
        [$date] = self::fromParts($day, $month, $year);
        if ($date > now()->toDateString() && ($day || $month)) {
            return 'Ngày không được ở tương lai.';
        }

        return null;
    }

    public static function format(?CarbonInterface $date, DatePrecision $precision): string
    {
        if (! $date || $precision === DatePrecision::Unknown) {
            return '—';
        }

        return match ($precision) {
            DatePrecision::Day => $date->format('d/m/Y'),
            DatePrecision::Month => $date->format('m/Y'),
            default => $date->format('Y'),
        };
    }

    /**
     * So sánh hai ngày theo độ chính xác chung thấp nhất. <0: a trước b, 0: không phân biệt được, >0: a sau b.
     *
     * @param  array{0: ?int, 1: ?int, 2: ?int}  $a  [ngày, tháng, năm]
     */
    public static function compare(array $a, array $b): int
    {
        foreach ([2, 1, 0] as $i) {
            if (! $a[$i] || ! $b[$i]) {
                return 0;
            }
            if ($a[$i] !== $b[$i]) {
                return $a[$i] <=> $b[$i];
            }
        }

        return 0;
    }
}
