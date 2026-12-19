<?php

namespace App\Http\Controllers;

use App\Enums\FundStatus;
use App\Models\FundTransaction;
use App\Models\Setting;
use App\Services\FundLedgerService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FundController extends Controller
{
    public function __construct(private FundLedgerService $ledger) {}

    public function index(Request $request)
    {
        Gate::authorize('fund.view');
        $admin = $request->user()->can('fund.manage');
        $monthStart = now()->startOfMonth()->toDateString();
        $yearStart = now()->startOfYear()->toDateString();

        return view('fund.index', [
            'balance' => $this->ledger->balance(),
            'month' => $this->ledger->report($monthStart, now()->toDateString()),
            'year' => $this->ledger->report($yearStart, now()->toDateString()),
            'recent' => $this->ledger->confirmed()->with('category')->orderByDesc('occurred_on')->orderByDesc('id')->limit(8)->get(),
            'drafts' => $admin ? FundTransaction::where('status', FundStatus::Draft->value)->count() : 0,
            'admin' => $admin,
            'visible' => Setting::bool(FundLedgerService::SETTING_VISIBLE),
            'secondConfirmer' => Setting::bool(FundLedgerService::SETTING_SECOND_CONFIRMER, true),
            'secondActive' => $this->ledger->requiresSecondConfirmer(),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        Gate::authorize('settings.manage');

        $old = ['visible' => Setting::bool(FundLedgerService::SETTING_VISIBLE), 'second' => Setting::bool(FundLedgerService::SETTING_SECOND_CONFIRMER, true)];
        Setting::put(FundLedgerService::SETTING_VISIBLE, $request->boolean('visible'));
        Setting::put(FundLedgerService::SETTING_SECOND_CONFIRMER, $request->boolean('second'));
        ActivityLogger::log('fund.settings_updated', null, $old, ['visible' => $request->boolean('visible'), 'second' => $request->boolean('second')], $request->user()->id);

        return back()->with('status', 'Đã lưu cài đặt quỹ.');
    }
}
