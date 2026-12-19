<?php

namespace Tests\Unit;

use App\Enums\DatePrecision;
use App\Support\PartialDate;
use App\Support\VietnameseText;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SupportTest extends TestCase
{
    #[DataProvider('names')]
    public function test_vietnamese_text_is_normalized(string $input, string $expected): void
    {
        $this->assertSame($expected, VietnameseText::normalize($input));
    }

    public static function names(): array
    {
        return [
            ['Nguyễn Đức Thắng', 'nguyen duc thang'],
            ['  ĐẶNG   Thị  Hồng ', 'dang thi hong'],
            ['Lê Văn Ơn', 'le van on'],
            ['Trần', 'tran'],
            ['', ''],
        ];
    }

    public function test_like_wildcards_are_escaped(): void
    {
        $this->assertSame('100\\%\\_a', VietnameseText::escapeLike('100%_a'));
    }

    public function test_partial_date_from_parts(): void
    {
        $this->assertSame(['1950-03-07', DatePrecision::Day], PartialDate::fromParts(7, 3, 1950));
        $this->assertSame(['1950-03-01', DatePrecision::Month], PartialDate::fromParts(null, 3, 1950));
        $this->assertSame(['1950-01-01', DatePrecision::Year], PartialDate::fromParts(null, null, 1950));
        $this->assertSame([null, DatePrecision::Unknown], PartialDate::fromParts(null, null, null));
    }

    public function test_partial_date_validation(): void
    {
        $this->assertNull(PartialDate::validate(29, 2, 2000));
        $this->assertNotNull(PartialDate::validate(30, 2, 2000));
        $this->assertNotNull(PartialDate::validate(null, 5, null));
        $this->assertNotNull(PartialDate::validate(5, null, 1990));
        $this->assertNotNull(PartialDate::validate(null, null, 500));
        $this->assertNull(PartialDate::validate(null, null, null));
    }

    public function test_partial_date_format_and_compare(): void
    {
        $d = Carbon::parse('1950-03-07');
        $this->assertSame('07/03/1950', PartialDate::format($d, DatePrecision::Day));
        $this->assertSame('03/1950', PartialDate::format($d, DatePrecision::Month));
        $this->assertSame('1950', PartialDate::format($d, DatePrecision::Year));
        $this->assertSame('—', PartialDate::format(null, DatePrecision::Unknown));

        $this->assertLessThan(0, PartialDate::compare([null, null, 1940], [null, null, 1950]));
        $this->assertSame(0, PartialDate::compare([null, null, 1950], [5, 3, 1950]));
        $this->assertGreaterThan(0, PartialDate::compare([null, 5, 1950], [null, 3, 1950]));
    }
}
