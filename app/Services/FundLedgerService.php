<?php

namespace App\Services;

use App\Enums\FundStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\FundTransaction;
use App\Models\Setting;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sổ quỹ: nháp → xác nhận → chỉ đảo. Số dư luôn tính bằng truy vấn trên giao dịch đã xác nhận.
 */
class FundLedgerService
{
    public const SETTING_VISIBLE = 'fund_visible_to_members';

    public const SETTING_SECOND_CONFIRMER = 'fund_require_second_confirmer';

    // ------------------------------------------------------------------ Nháp

    public function createDraft(User $actor, array $data): FundTransaction
    {
        $t = new FundTransaction($data);
        $t->status = FundStatus::Draft;
        $t->created_by = $actor->id;
        $t->save();

        ActivityLogger::log('fund.created', $t, [], $this->snapshot($t), $actor->id);

        return $t;
    }

    public function updateDraft(User $actor, FundTransaction $t, array $data): FundTransaction
    {
        $this->assertDraft($t);
        if ($t->reversal_of_id) {
            // Phiếu đảo phải giữ nguyên loại/số tiền/danh mục của phiếu gốc.
            $data = array_diff_key($data, array_flip(['type', 'amount', 'category_id']));
        }
        $t->fill($data);
        $changes = $t->getDirty();
        if ($changes) {
            $old = array_intersect_key($t->getOriginal(), $changes);
            $t->save();
            ActivityLogger::log('fund.updated', $t, $this->norm($old), $this->norm($changes), $actor->id);
        }

        return $t;
    }

    public function deleteDraft(User $actor, FundTransaction $t): void
    {
        $this->assertDraft($t);
        $snapshot = $this->snapshot($t);
        $t->delete();
        ActivityLogger::log('fund.deleted', $t, $snapshot, [], $actor->id);
    }

    // ------------------------------------------------------------------ Xác nhận

    public function confirm(User $actor, FundTransaction $t): FundTransaction
    {
        return DB::transaction(function () use ($actor, $t) {
            $locked = FundTransaction::query()->whereKey($t->id)->lockForUpdate()->firstOrFail();
            $this->assertDraft($locked);

            if ($this->requiresSecondConfirmer() && $locked->created_by === $actor->id) {
                throw ValidationException::withMessages(['confirm' => 'Người xác nhận phải khác người tạo giao dịch.']);
            }

            $code = $this->nextCode($locked);
            // Cập nhật thẳng (không qua model) vì đây là bước hợp lệ duy nhất đi từ nháp sang xác nhận.
            DB::table('fund_transactions')->where('id', $locked->id)->where('status', FundStatus::Draft->value)->update([
                'status' => FundStatus::Confirmed->value, 'code' => $code,
                'confirmed_by' => $actor->id, 'confirmed_at' => now(), 'updated_at' => now(),
            ]);

            $fresh = $locked->fresh();
            ActivityLogger::log('fund.confirmed', $fresh, ['status' => 'draft'], ['status' => 'confirmed', 'code' => $code, 'amount' => $fresh->amount], $actor->id);

            return $fresh;
        });
    }

    /** Hai người khi có từ 2 quản trị đang hoạt động và cài đặt bật (mặc định bật). */
    public function requiresSecondConfirmer(): bool
    {
        return Setting::bool(self::SETTING_SECOND_CONFIRMER, true)
            && User::query()->where('role', UserRole::Admin->value)->where('status', UserStatus::Active->value)->count() >= 2;
    }

    // ------------------------------------------------------------------ Đảo

    /** Tạo phiếu đảo (nháp) ngược loại, cùng số tiền và danh mục; cần xác nhận như phiếu thường. */
    public function reverse(User $actor, FundTransaction $t, string $reason): FundTransaction
    {
        if (! $t->isConfirmed()) {
            throw ValidationException::withMessages(['reverse' => 'Chỉ giao dịch đã xác nhận mới có thể đảo.']);
        }
        if ($t->reversal_of_id) {
            throw ValidationException::withMessages(['reverse' => 'Phiếu đảo không thể đảo tiếp.']);
        }

        try {
            return DB::transaction(function () use ($actor, $t, $reason) {
                if (FundTransaction::where('reversal_of_id', $t->id)->exists()) {
                    throw ValidationException::withMessages(['reverse' => 'Giao dịch này đã có phiếu đảo.']);
                }

                $r = new FundTransaction([
                    'type' => $t->type->opposite(), 'category_id' => $t->category_id, 'amount' => $t->amount,
                    'occurred_on' => now()->toDateString(), 'member_id' => $t->member_id, 'counterparty_name' => $t->counterparty_name,
                    'description' => "Đảo phiếu {$t->code}: {$reason}", 'reversal_of_id' => $t->id, 'reversal_reason' => $reason,
                ]);
                $r->status = FundStatus::Draft;
                $r->created_by = $actor->id;
                $r->save();

                ActivityLogger::log('fund.reversal_created', $r, [], ['dao_phieu' => $t->code, 'ly_do' => $reason], $actor->id);

                return $r;
            });
        } catch (QueryException) {
            throw ValidationException::withMessages(['reverse' => 'Giao dịch này đã có phiếu đảo.']);
        }
    }

    // ------------------------------------------------------------------ Số liệu

    /** Số dư = tổng thu − tổng chi của giao dịch đã xác nhận (đến hết $until nếu có). */
    public function balance(?string $until = null): int
    {
        $row = $this->confirmed()->when($until, fn ($q) => $q->where('occurred_on', '<=', $until))
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE -amount END), 0) as b")->first();

        return (int) $row->b;
    }

    /** @return array{opening: int, income: int, expense: int, closing: int, by_category: list<array<string,mixed>>} */
    public function report(string $from, string $to): array
    {
        $opening = $this->balance(date('Y-m-d', strtotime($from.' -1 day')));
        $rows = $this->confirmed()->whereBetween('occurred_on', [$from, $to])
            ->join('fund_categories', 'fund_categories.id', '=', 'fund_transactions.category_id')
            ->selectRaw('fund_transactions.type as type, fund_categories.name as category, COUNT(*) as n, SUM(fund_transactions.amount) as total')
            ->groupBy('fund_transactions.type', 'fund_categories.name')->orderBy('fund_transactions.type', 'desc')->orderBy('fund_categories.name')->get();

        $income = (int) $rows->where('type', 'income')->sum('total');
        $expense = (int) $rows->where('type', 'expense')->sum('total');

        return [
            'opening' => $opening, 'income' => $income, 'expense' => $expense, 'closing' => $opening + $income - $expense,
            'by_category' => $rows->map(fn ($r) => ['type' => $r->type, 'category' => $r->category, 'count' => (int) $r->n, 'total' => (int) $r->total])->all(),
        ];
    }

    public function confirmed()
    {
        return FundTransaction::query()->where('status', FundStatus::Confirmed->value);
    }

    // ------------------------------------------------------------------ Nội bộ

    /** Số phiếu liên tục theo loại và năm; khóa dòng đếm để hai xác nhận đồng thời không trùng số. */
    private function nextCode(FundTransaction $t): string
    {
        $prefix = $t->type->prefix().'-'.$t->occurred_on->format('Y');
        DB::table('fund_counters')->insertOrIgnore(['prefix' => $prefix, 'last' => 0]);
        $row = DB::table('fund_counters')->where('prefix', $prefix)->lockForUpdate()->first();
        $next = $row->last + 1;
        DB::table('fund_counters')->where('prefix', $prefix)->update(['last' => $next]);

        return sprintf('%s-%04d', $prefix, $next);
    }

    private function assertDraft(FundTransaction $t): void
    {
        if ($t->isConfirmed()) {
            throw ValidationException::withMessages(['status' => 'Giao dịch đã xác nhận không được sửa hoặc xóa. Hãy tạo giao dịch đảo.']);
        }
    }

    private function snapshot(FundTransaction $t): array
    {
        return $this->norm($t->only(['type', 'category_id', 'amount', 'occurred_on', 'description', 'counterparty_name']));
    }

    private function norm(array $a): array
    {
        return array_map(fn ($v) => $v instanceof \BackedEnum ? $v->value : ($v instanceof \DateTimeInterface ? $v->format('Y-m-d') : $v), $a);
    }
}
