<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class LibraryItem extends Model
{
    use SoftDeletes;

    public const KINDS = ['genealogy_book' => 'Gia phả / phả ký', 'stele' => 'Bia, sắc phong', 'history' => 'Lịch sử dòng họ', 'photo' => 'Ảnh tư liệu', 'other' => 'Khác'];

    protected $guarded = ['id', 'uuid'];

    protected $casts = ['allow_download' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function kindLabel(): string
    {
        return self::KINDS[$this->kind] ?? 'Khác';
    }
}
