<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Thông tin dòng họ do quản trị cấu hình (bảng settings), dùng cho tiêu đề "Gia Phả Dòng Họ …".
 */
final class ClanProfile
{
    /** Khóa cấu hình => độ dài tối đa. */
    public const FIELDS = [
        'surname' => 30,
        'branch' => 60,
        'sub_branch' => 60,
        'place' => 120,
        'motto' => 150,
        'couplet_right' => 80,
        'couplet_left' => 80,
    ];

    public const DEFAULT_MOTTO = 'Cây có cội, nước có nguồn';

    /** @param array<string, string> $values */
    private function __construct(private readonly array $values) {}

    /** Đọc một lần (một truy vấn) cho mỗi request. */
    public static function current(): self
    {
        $attributes = request()->attributes;
        if (! $attributes->has(self::class)) {
            $stored = Setting::query()->where('key', 'like', 'clan\_%')->pluck('value', 'key');
            $values = [];
            foreach (array_keys(self::FIELDS) as $field) {
                $values[$field] = trim((string) $stored->get("clan_{$field}", ''));
            }
            $attributes->set(self::class, new self($values));
        }

        return $attributes->get(self::class);
    }

    public static function forget(): void
    {
        request()->attributes->remove(self::class);
    }

    public function get(string $field): string
    {
        return $this->values[$field] ?? '';
    }

    public function isConfigured(): bool
    {
        return $this->get('surname') !== '';
    }

    /** "Gia Phả Dòng Họ Đỗ" (chưa cấu hình: "Gia Phả Dòng Họ"). */
    public function title(): string
    {
        return trim('Gia Phả Dòng Họ '.$this->get('surname'));
    }

    /** "Chi II · Cành Trưởng" */
    public function branchLine(): string
    {
        return implode(' · ', array_filter([$this->get('branch'), $this->get('sub_branch')]));
    }

    public function fullTitle(): string
    {
        return implode(' – ', array_filter([$this->title(), $this->get('branch'), $this->get('sub_branch')]));
    }

    /** Tên ngắn cho menu, tab trình duyệt: "Họ Đỗ" hoặc tên mặc định của ứng dụng. */
    public function shortName(): string
    {
        return $this->isConfigured() ? 'Họ '.$this->get('surname') : 'Nhà Họ';
    }

    public function motto(): string
    {
        return $this->get('motto') ?: self::DEFAULT_MOTTO;
    }
}
