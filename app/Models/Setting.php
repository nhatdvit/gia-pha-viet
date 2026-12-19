<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Cài đặt dạng khóa/giá trị (ít, đọc nhiều lần trong một request nên đệm trong bộ nhớ). */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    private static array $memo = [];

    public static function get(string $key, ?string $default = null): ?string
    {
        return self::$memo[$key] ??= (self::query()->whereKey($key)->value('value') ?? $default);
    }

    public static function bool(string $key, bool $default = false): bool
    {
        return in_array(self::get($key, $default ? '1' : '0'), ['1', 'true'], true);
    }

    public static function put(string $key, string|bool|null $value): void
    {
        $value = is_bool($value) ? ($value ? '1' : '0') : $value;
        self::query()->updateOrInsert(['key' => $key], ['value' => $value, 'updated_at' => now(), 'created_at' => now()]);
        self::$memo[$key] = $value;
    }

    public static function flushMemo(): void
    {
        self::$memo = [];
    }
}
