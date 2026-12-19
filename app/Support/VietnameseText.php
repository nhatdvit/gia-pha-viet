<?php

namespace App\Support;

use Normalizer;

class VietnameseText
{
    /** Chuẩn hóa để tìm kiếm: bỏ dấu, đ→d, chữ thường, gọn khoảng trắng. "Nguyễn Đức" → "nguyen duc". */
    public static function normalize(?string $text): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        $text = str_replace(['đ', 'Đ'], ['d', 'D'], $text);
        $decomposed = Normalizer::normalize($text, Normalizer::FORM_D) ?: $text;
        $plain = preg_replace('/\p{Mn}+/u', '', $decomposed);

        return trim(preg_replace('/\s+/u', ' ', mb_strtolower($plain)));
    }

    /** Escape ký tự đặc biệt của LIKE. */
    public static function escapeLike(string $text): string
    {
        return addcslashes($text, '\\%_');
    }
}
