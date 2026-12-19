<?php

namespace App\Http\Controllers;

use App\Enums\FundStatus;
use App\Enums\FundType;
use App\Http\Requests\FundReverseRequest;
use App\Http\Requests\FundTransactionRequest;
use App\Models\FundCategory;
use App\Models\FundTransaction;
use App\Services\FundLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FundTransactionController extends Controller
{
    public function __construct(private FundLedgerService $ledger) {}

    public function index(Request $request)
    {
        Gate::authorize('fund.view');
        $admin = $request->user()->can('fund.manage');
        $f = $request->validate([
            'type' => ['nullable', 'in:income,expense'], 'status' => ['nullable', 'in:draft,confirmed'],
            'category' => ['nullable', 'integer'], 'from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $query = FundTransaction::query()->with(['category', 'member:id,uuid,full_name'])
            ->when(! $admin, fn ($q) => $q->where('status', FundStatus::Confirmed->value))     // thành viên chỉ thấy đã xác nhận
            ->when($f['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
            ->when($admin ? ($f['status'] ?? null) : null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['category'] ?? null, fn ($q, $v) => $q->where('category_id', $v))
            ->when($f['from'] ?? null, fn ($q, $v) => $q->where('occurred_on', '>=', $v))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->where('occurred_on', '<=', $v))
            ->when($f['q'] ?? null, fn ($q, $v) => $q->where(function ($w) use ($v, $admin) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $v).'%';
                $w->where('description', 'like', $like)->orWhere('code', 'like', $like);
                if ($admin) {
                    $w->orWhere('counterparty_name', 'like', $like);
                }
            }))
            ->orderByDesc('occurred_on')->orderByDesc('id');

        return view('fund.transactions.index', [
            'transactions' => $query->paginate(20)->withQueryString(),
            'filters' => $f + ['type' => null, 'status' => null, 'category' => null, 'from' => null, 'to' => null, 'q' => null],
            'categories' => FundCategory::orderBy('type')->orderBy('name')->get(),
            'admin' => $admin,
        ]);
    }

    public function create()
    {
        Gate::authorize('fund.manage');

        return view('fund.transactions.form', ['transaction' => new FundTransaction(['type' => FundType::Income]), 'categories' => $this->categories()]);
    }

    public function store(FundTransactionRequest $request): RedirectResponse
    {
        $t = $this->ledger->createDraft($request->user(), $request->payload());

        return redirect()->route('fund.transactions.show', $t)->with('status', 'Đã lưu bản nháp. Cần xác nhận để ghi vào sổ quỹ.');
    }

    public function show(Request $request, FundTransaction $transaction)
    {
        Gate::authorize('fund.view');
        $admin = $request->user()->can('fund.manage');
        abort_if(! $admin && ! $transaction->isConfirmed(), 404);
        $transaction->load(['category', 'member', 'creator:id,name', 'confirmer:id,name', 'reversalOf:id,uuid,code', 'reversedBy:id,uuid,code,status,reversal_of_id']);

        return view('fund.transactions.show', [
            'transaction' => $transaction, 'admin' => $admin,
            'needsSecond' => $this->ledger->requiresSecondConfirmer(),
        ]);
    }

    public function edit(FundTransaction $transaction)
    {
        Gate::authorize('fund.manage');
        abort_if($transaction->isConfirmed(), 403, 'Giao dịch đã xác nhận không được sửa. Hãy tạo giao dịch đảo.');

        return view('fund.transactions.form', ['transaction' => $transaction, 'categories' => $this->categories()]);
    }

    public function update(FundTransactionRequest $request, FundTransaction $transaction): RedirectResponse
    {
        $this->ledger->updateDraft($request->user(), $transaction, $request->payload());

        return redirect()->route('fund.transactions.show', $transaction)->with('status', 'Đã lưu bản nháp.');
    }

    public function destroy(Request $request, FundTransaction $transaction): RedirectResponse
    {
        Gate::authorize('fund.manage');
        $this->ledger->deleteDraft($request->user(), $transaction);

        return redirect()->route('fund.transactions.index')->with('status', 'Đã xóa bản nháp.');
    }

    public function confirm(Request $request, FundTransaction $transaction): RedirectResponse
    {
        Gate::authorize('fund.manage');
        $t = $this->ledger->confirm($request->user(), $transaction);

        return redirect()->route('fund.transactions.show', $t)->with('status', "Đã xác nhận, số phiếu {$t->code}.");
    }

    public function reverse(FundReverseRequest $request, FundTransaction $transaction): RedirectResponse
    {
        $r = $this->ledger->reverse($request->user(), $transaction, $request->validated('reason'));

        return redirect()->route('fund.transactions.show', $r)->with('status', 'Đã tạo phiếu đảo (nháp). Hãy xác nhận để ghi vào sổ quỹ.');
    }

    private function categories()
    {
        return FundCategory::where('is_active', true)->orderBy('type')->orderBy('name')->get();
    }
}
