<?php

namespace App\Support;

/** Số điện thoại Việt Nam, lưu dạng 0xxxxxxxxx. */
final class Phone
{
    public static function normalize(?string $input): ?string
    {
        $digits = preg_replace('/[\s.\-()]/', '', (string) $input);
        $digits = preg_replace('/^(\+84|84(?=\d{9}$))/', '0', $digits);

        return preg_match('/^0\d{9}$/', $digits) ? $digits : null;
    }
}
