<?php

namespace App\Models;

use App\Enums\FundStatus;
use App\Enums\FundType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;
use LogicException;

/**
 * Giao dịch quỹ. Đã xác nhận là bất biến: chặn ở model (ngoại lệ) và ở CSDL (trigger).
 * Chỉ FundLedgerService được chuyển nháp → xác nhận.
 */
class FundTransaction extends Model
{
    protected $guarded = ['id', 'uuid', 'code', 'status', 'confirmed_by', 'confirmed_at'];

    protected static function booted(): void
    {
        static::creating(fn (self $t) => $t->uuid ??= (string) Str::uuid());
        static::updating(function (self $t) {
            if ($t->getRawOriginal('status') === FundStatus::Confirmed->value) {
                throw new LogicException('Giao dịch quỹ đã xác nhận không được sửa. Hãy tạo giao dịch đảo.');
            }
        });
        static::deleting(function (self $t) {
            if ($t->status === FundStatus::Confirmed) {
                throw new LogicException('Giao dịch quỹ đã xác nhận không được xóa. Hãy tạo giao dịch đảo.');
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected function casts(): array
    {
        return [
            'type' => FundType::class,
            'status' => FundStatus::class,
            'occurred_on' => 'date',
            'confirmed_at' => 'datetime',
            'amount' => 'integer',
        ];
    }

    public function isConfirmed(): bool
    {
        return $this->status === FundStatus::Confirmed;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FundCategory::class, 'category_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }

    public function reversedBy(): HasOne
    {
        return $this->hasOne(self::class, 'reversal_of_id');
    }

    /** 1.250.000 ₫ */
    public function money(): string
    {
        return self::format($this->amount);
    }

    public static function format(int $amount): string
    {
        return number_format($amount, 0, ',', '.').' ₫';
    }
}
