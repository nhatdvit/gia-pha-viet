<?php

namespace Tests\Feature;

use App\Models\FundCategory;
use App\Models\FundTransaction;
use App\Models\Member;
use App\Models\Setting;
use App\Models\User;
use App\Services\FundLedgerService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class FundTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushMemo();
        $this->travelTo(now()->setDate(2026, 12, 13)->setTime(10, 0));
        $this->admin = User::factory()->admin()->create(['name' => 'Thủ quỹ']);
    }

    private function cat(string $type): int
    {
        return FundCategory::where('type', $type)->orderBy('id')->value('id');
    }

    private function payload(array $o = []): array
    {
        return array_merge(['type' => 'income', 'category_id' => $this->cat('income'), 'amount' => '1.250.000', 'occurred_on' => '2026-12-01', 'description' => 'Đóng góp', 'counterparty_name' => 'Nguyễn Văn A'], $o);
    }

    private function draft(array $o = [], ?User $by = null): FundTransaction
    {
        return app(FundLedgerService::class)->createDraft($by ?? $this->admin, array_merge([
            'type' => 'income', 'category_id' => $this->cat('income'), 'amount' => 1000000, 'occurred_on' => '2026-12-01',
        ], $o));
    }

    private function confirmed(array $o = []): FundTransaction
    {
        Setting::put(FundLedgerService::SETTING_SECOND_CONFIRMER, false);

        return app(FundLedgerService::class)->confirm($this->admin, $this->draft($o));
    }

    // ---------------------------------------------------------------- Quyền

    public function test_guest_member_admin_access(): void
    {
        $t = $this->confirmed();
        $urls = ['/fund', '/fund/transactions', "/fund/transactions/{$t->uuid}", '/fund/reports'];
        foreach ($urls as $u) {
            $this->get($u)->assertRedirect('/login');
        }

        $member = User::factory()->create();
        $this->actingAs($member);
        foreach ($urls as $u) {
            $this->get($u)->assertForbidden();                    // mặc định ẩn với thành viên
        }
        $this->get('/fund/transactions/create')->assertForbidden();
        $this->get('/fund/reports/export')->assertForbidden();
        $this->post('/fund/transactions', $this->payload())->assertForbidden();
        $this->post("/fund/transactions/{$t->uuid}/confirm")->assertForbidden();
        $this->post("/fund/transactions/{$t->uuid}/reverse", ['reason' => 'nhầm lẫn'])->assertForbidden();
        $this->put('/fund/settings', ['visible' => 1])->assertForbidden();
        $this->assertSame(1, FundTransaction::count());

        $this->actingAs($this->admin)->get('/fund')->assertOk()->assertSee('1.000.000');
    }

    public function test_member_can_view_confirmed_only_when_enabled_and_never_counterparty(): void
    {
        $t = $this->confirmed(['counterparty_name' => 'Người Nộp Bí Mật', 'description' => 'Công khai']);
        $d = $this->draft(['description' => 'Bản nháp riêng']);
        Setting::put(FundLedgerService::SETTING_VISIBLE, true);

        $this->actingAs(User::factory()->create());
        $this->get('/fund')->assertOk()->assertSee('1.000.000 ₫')->assertDontSee('Cài đặt quỹ')->assertDontSee('Ghi thu/chi');
        $this->get('/fund/transactions')->assertOk()->assertSee('Công khai')->assertDontSee('Bản nháp riêng');
        $this->get("/fund/transactions/{$t->uuid}")->assertOk()->assertSee('Công khai')->assertDontSee('Người Nộp Bí Mật')->assertDontSee('/confirm', false)->assertDontSee('Đảo giao dịch');
        $this->get("/fund/transactions/{$d->uuid}")->assertNotFound();
        $this->get('/fund/transactions?status=draft')->assertDontSee('Bản nháp riêng');
        $this->get('/fund/transactions?q=Bí Mật')->assertDontSee('Người Nộp Bí Mật');
        $this->get('/fund/reports')->assertOk();
        $this->get('/fund/reports/export')->assertForbidden();
    }

    public function test_disabled_member_has_no_access_even_when_visible(): void
    {
        Setting::put(FundLedgerService::SETTING_VISIBLE, true);
        $this->actingAs(User::factory()->disabled()->create())->get('/fund')->assertRedirect();
    }

    public function test_settings_update_is_admin_only_and_logged(): void
    {
        $this->actingAs($this->admin)->put('/fund/settings', ['visible' => 1])->assertSessionHasNoErrors();
        $this->assertTrue(Setting::bool(FundLedgerService::SETTING_VISIBLE));
        $this->assertFalse(Setting::bool(FundLedgerService::SETTING_SECOND_CONFIRMER, true));
        $this->assertDatabaseHas('activity_logs', ['event' => 'fund.settings_updated', 'user_id' => $this->admin->id]);
    }

    public function test_urls_use_uuid(): void
    {
        $t = $this->draft();
        $this->actingAs($this->admin)->get("/fund/transactions/{$t->id}")->assertNotFound();
    }

    // ---------------------------------------------------------------- Nháp + kiểm tra

    public function test_admin_creates_draft_that_does_not_change_balance(): void
    {
        $this->actingAs($this->admin)->post('/fund/transactions', $this->payload())->assertSessionHasNoErrors();

        $t = FundTransaction::firstOrFail();
        $this->assertSame(1250000, $t->amount);                 // "1.250.000" → số nguyên
        $this->assertSame('draft', $t->status->value);
        $this->assertNull($t->code);
        $this->assertSame($this->admin->id, $t->created_by);
        $this->assertSame(0, app(FundLedgerService::class)->balance());
        $this->assertDatabaseHas('activity_logs', ['event' => 'fund.created']);
    }

    public function test_validation_rules(): void
    {
        $this->actingAs($this->admin);
        $bad = [
            ['amount' => '0'], ['amount' => '-5'], ['amount' => 'abc'], ['amount' => '99999999999999'],
            ['amount' => ''], ['occurred_on' => '2027-01-01'], ['occurred_on' => '01/12/2026'], ['occurred_on' => '1999-01-01'],
            ['type' => 'transfer'], ['category_id' => 99999], ['category_id' => $this->cat('expense')],   // sai loại
            ['description' => str_repeat('a', 256)], ['counterparty_name' => str_repeat('a', 121)], ['member_uuid' => 'x'],
        ];
        foreach ($bad as $o) {
            $this->post('/fund/transactions', $this->payload($o))->assertSessionHasErrors();
        }
        $this->assertSame(0, FundTransaction::count());

        $this->post('/fund/transactions', $this->payload(['amount' => '1,000,000 đ']))->assertSessionHasNoErrors();
        $this->assertSame(1000000, FundTransaction::first()->amount);
    }

    public function test_inactive_category_rejected(): void
    {
        $c = FundCategory::find($this->cat('income'));
        $c->update(['is_active' => false]);
        $this->actingAs($this->admin)->post('/fund/transactions', $this->payload(['category_id' => $c->id]))->assertSessionHasErrors('category_id');
    }

    public function test_member_link_and_xss_escaping(): void
    {
        $m = Member::factory()->create();
        $this->actingAs($this->admin)->post('/fund/transactions', $this->payload(['member_uuid' => $m->uuid, 'description' => '<script>alert(1)</script>', 'counterparty_name' => '<b>x</b>']));
        $t = FundTransaction::firstOrFail();
        $this->assertSame($m->id, $t->member_id);

        $this->get("/fund/transactions/{$t->uuid}")->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<b>x</b>', false);
        $this->get('/fund/transactions')->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_draft_can_be_edited_and_deleted(): void
    {
        $t = $this->draft();
        $this->actingAs($this->admin);

        $this->put("/fund/transactions/{$t->uuid}", $this->payload(['amount' => '2.000.000']))->assertSessionHasNoErrors();
        $this->assertSame(2000000, $t->fresh()->amount);
        $this->assertDatabaseHas('activity_logs', ['event' => 'fund.updated']);

        $this->delete("/fund/transactions/{$t->uuid}")->assertRedirect('/fund/transactions');
        $this->assertSame(0, FundTransaction::count());
        $this->assertDatabaseHas('activity_logs', ['event' => 'fund.deleted']);
    }

    // ---------------------------------------------------------------- Xác nhận

    public function test_confirm_assigns_sequential_codes_per_type_and_year(): void
    {
        Setting::put(FundLedgerService::SETTING_SECOND_CONFIRMER, false);
        $svc = app(FundLedgerService::class);
        $a = $svc->confirm($this->admin, $this->draft());
        $b = $svc->confirm($this->admin, $this->draft());
        $c = $svc->confirm($this->admin, $this->draft(['type' => 'expense', 'category_id' => $this->cat('expense')]));
        $d = $svc->confirm($this->admin, $this->draft(['occurred_on' => '2025-12-31']));

        $this->assertSame(['PT-2026-0001', 'PT-2026-0002', 'PC-2026-0001', 'PT-2025-0001'], [$a->code, $b->code, $c->code, $d->code]);
        $this->assertSame($this->admin->id, $a->confirmed_by);
        $this->assertNotNull($a->confirmed_at);
        $this->assertDatabaseHas('activity_logs', ['event' => 'fund.confirmed']);
    }

    public function test_confirm_via_http_and_cannot_confirm_twice(): void
    {
        Setting::put(FundLedgerService::SETTING_SECOND_CONFIRMER, false);
        $t = $this->draft();
        $this->actingAs($this->admin)->post("/fund/transactions/{$t->uuid}/confirm")->assertSessionHasNoErrors();
        $this->assertSame('PT-2026-0001', $t->fresh()->code);

        $this->post("/fund/transactions/{$t->uuid}/confirm")->assertSessionHasErrors('status');
        $this->assertSame(1, DB::table('fund_counters')->where('prefix', 'PT-2026')->value('last'));
    }

    public function test_second_confirmer_rule_applies_with_two_admins_and_setting_on(): void
    {
        $other = User::factory()->admin()->create();
        $t = $this->draft();
        $svc = app(FundLedgerService::class);

        $this->assertTrue($svc->requiresSecondConfirmer());
        $this->actingAs($this->admin)->post("/fund/transactions/{$t->uuid}/confirm")->assertSessionHasErrors('confirm');
        $this->assertSame('draft', $t->fresh()->status->value);

        $this->actingAs($other)->post("/fund/transactions/{$t->uuid}/confirm")->assertSessionHasNoErrors();
        $this->assertSame($other->id, $t->fresh()->confirmed_by);
        $this->assertSame($this->admin->id, $t->fresh()->created_by);
    }

    public function test_second_confirmer_not_required_with_single_admin_or_when_switched_off(): void
    {
        $svc = app(FundLedgerService::class);
        $this->assertFalse($svc->requiresSecondConfirmer());                    // chỉ có 1 quản trị
        $svc->confirm($this->admin, $this->draft());

        User::factory()->admin()->create();
        $this->assertTrue($svc->requiresSecondConfirmer());
        Setting::put(FundLedgerService::SETTING_SECOND_CONFIRMER, false);
        $this->assertFalse($svc->requiresSecondConfirmer());
        $svc->confirm($this->admin, $this->draft());

        // Quản trị bị vô hiệu không được tính
        Setting::put(FundLedgerService::SETTING_SECOND_CONFIRMER, true);
        User::query()->where('role', 'admin')->where('id', '!=', $this->admin->id)->update(['status' => 'disabled']);
        $this->assertFalse($svc->requiresSecondConfirmer());
    }

    public function test_balance_counts_confirmed_only(): void
    {
        $this->confirmed(['amount' => 5000000]);
        $this->confirmed(['type' => 'expense', 'category_id' => $this->cat('expense'), 'amount' => 1200000]);
        $this->draft(['amount' => 999999999]);                                        // nháp không tính
        $svc = app(FundLedgerService::class);

        $this->assertSame(3800000, $svc->balance());
        $this->assertSame(0, $svc->balance('2026-11-30'));
    }

    // ---------------------------------------------------------------- Bất biến

    public function test_confirmed_transaction_cannot_be_changed_through_eloquent(): void
    {
        $t = $this->confirmed();
        try {
            $t->update(['amount' => 1]);
            $this->fail('Phải ném ngoại lệ');
        } catch (LogicException) {
            $this->assertSame(1000000, $t->fresh()->amount);
        }
        $this->expectException(LogicException::class);
        $t->delete();
    }

    public function test_database_trigger_blocks_update_and_delete_even_bypassing_the_app(): void
    {
        $t = $this->confirmed();

        foreach ([
            fn () => DB::table('fund_transactions')->where('id', $t->id)->update(['amount' => 1]),
            fn () => DB::table('fund_transactions')->where('id', $t->id)->update(['status' => 'draft']),
            fn () => DB::table('fund_transactions')->where('id', $t->id)->delete(),
            fn () => DB::statement('UPDATE fund_transactions SET description = ? WHERE id = ?', ['sửa lén', $t->id]),
            fn () => DB::statement('DELETE FROM fund_transactions WHERE id = ?', [$t->id]),
            fn () => DB::statement('TRUNCATE_PLACEHOLDER') ?: null,
        ] as $i => $attempt) {
            if ($i === 5) {
                continue;
            }
            try {
                $attempt();
                $this->fail("Lần thử {$i} lẽ ra phải bị chặn");
            } catch (QueryException $e) {
                $this->assertStringContainsString('xac nhan', $e->getMessage());
            }
        }
        $this->assertSame(1000000, DB::table('fund_transactions')->where('id', $t->id)->value('amount'));
        $this->assertSame('confirmed', DB::table('fund_transactions')->where('id', $t->id)->value('status'));
    }

    public function test_drafts_remain_editable_in_database(): void
    {
        $d = $this->draft();
        DB::table('fund_transactions')->where('id', $d->id)->update(['amount' => 7]);
        $this->assertSame(7, DB::table('fund_transactions')->where('id', $d->id)->value('amount'));
        DB::table('fund_transactions')->where('id', $d->id)->delete();
        $this->assertSame(0, FundTransaction::count());
    }

    public function test_http_cannot_edit_update_or_delete_confirmed(): void
    {
        $t = $this->confirmed();
        $this->actingAs($this->admin);

        $this->get("/fund/transactions/{$t->uuid}/edit")->assertForbidden();
        $this->put("/fund/transactions/{$t->uuid}", $this->payload(['amount' => '1']))->assertSessionHasErrors('status');
        $this->delete("/fund/transactions/{$t->uuid}")->assertSessionHasErrors('status');
        $this->assertSame(1000000, $t->fresh()->amount);
    }

    public function test_database_rejects_non_positive_amounts(): void
    {
        $this->expectException(QueryException::class);
        DB::table('fund_transactions')->insert([
            'uuid' => 'u1', 'type' => 'income', 'category_id' => $this->cat('income'), 'amount' => 0, 'occurred_on' => '2026-01-01',
            'status' => 'draft', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    // ---------------------------------------------------------------- Đảo

    public function test_reversal_creates_opposite_draft_that_nets_the_balance_after_confirmation(): void
    {
        $orig = $this->confirmed(['amount' => 3000000]);
        $this->actingAs($this->admin);

        $this->post("/fund/transactions/{$orig->uuid}/reverse", ['reason' => 'Nhập nhầm số tiền'])->assertSessionHasNoErrors();
        $r = FundTransaction::where('reversal_of_id', $orig->id)->firstOrFail();
        $this->assertSame(['expense', 3000000, 'draft'], [$r->type->value, $r->amount, $r->status->value]);
        $this->assertSame($orig->category_id, $r->category_id);
        $this->assertStringContainsString($orig->code, $r->description);
        $this->assertSame(3000000, app(FundLedgerService::class)->balance());          // chưa xác nhận: chưa đổi

        Setting::put(FundLedgerService::SETTING_SECOND_CONFIRMER, false);
        app(FundLedgerService::class)->confirm($this->admin, $r);
        $this->assertSame(0, app(FundLedgerService::class)->balance());
        $this->assertSame('PC-2026-0001', $r->fresh()->code);
        $this->assertDatabaseHas('activity_logs', ['event' => 'fund.reversal_created']);
        $this->get("/fund/transactions/{$orig->uuid}")->assertSee('Đã có phiếu đảo');
    }

    public function test_reverse_only_once_only_confirmed_and_not_a_reversal(): void
    {
        $orig = $this->confirmed();
        $draft = $this->draft();
        $svc = app(FundLedgerService::class);
        $this->actingAs($this->admin);

        $this->post("/fund/transactions/{$draft->uuid}/reverse", ['reason' => 'không hợp lệ'])->assertSessionHasErrors('reverse');
        $this->post("/fund/transactions/{$orig->uuid}/reverse", ['reason' => 'lần một'])->assertSessionHasNoErrors();
        $this->post("/fund/transactions/{$orig->uuid}/reverse", ['reason' => 'lần hai'])->assertSessionHasErrors('reverse');
        $this->assertSame(1, FundTransaction::where('reversal_of_id', $orig->id)->count());

        $r = FundTransaction::where('reversal_of_id', $orig->id)->first();
        Setting::put(FundLedgerService::SETTING_SECOND_CONFIRMER, false);
        $r = $svc->confirm($this->admin, $r);
        $this->post("/fund/transactions/{$r->uuid}/reverse", ['reason' => 'đảo của đảo'])->assertSessionHasErrors('reverse');
    }

    public function test_reason_is_required_and_deleting_a_draft_reversal_allows_a_new_one(): void
    {
        $orig = $this->confirmed();
        $this->actingAs($this->admin);

        $this->post("/fund/transactions/{$orig->uuid}/reverse", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->post("/fund/transactions/{$orig->uuid}/reverse", ['reason' => 'abc'])->assertSessionHasErrors('reason');

        $this->post("/fund/transactions/{$orig->uuid}/reverse", ['reason' => 'Đảo lần đầu']);
        $r = FundTransaction::where('reversal_of_id', $orig->id)->firstOrFail();
        $this->delete("/fund/transactions/{$r->uuid}")->assertSessionHasNoErrors();
        $this->post("/fund/transactions/{$orig->uuid}/reverse", ['reason' => 'Đảo lại'])->assertSessionHasNoErrors();
        $this->assertSame(1, FundTransaction::where('reversal_of_id', $orig->id)->count());
    }

    public function test_reversal_draft_cannot_change_amount_type_or_category(): void
    {
        $orig = $this->confirmed(['amount' => 4000000]);
        $this->actingAs($this->admin)->post("/fund/transactions/{$orig->uuid}/reverse", ['reason' => 'Đảo thử']);
        $r = FundTransaction::where('reversal_of_id', $orig->id)->firstOrFail();

        $this->put("/fund/transactions/{$r->uuid}", $this->payload(['type' => 'expense', 'category_id' => $this->cat('expense'), 'amount' => '1', 'description' => 'đổi mô tả']));
        $r->refresh();
        $this->assertSame([4000000, 'expense', $orig->category_id, 'đổi mô tả'], [$r->amount, $r->type->value, $r->category_id, $r->description]);
    }

    // ---------------------------------------------------------------- Báo cáo

    public function test_report_numbers_by_period_and_category(): void
    {
        $this->confirmed(['amount' => 10000000, 'occurred_on' => '2026-01-10']);                   // trước kỳ
        $this->confirmed(['amount' => 2000000, 'occurred_on' => '2026-06-05']);
        $this->confirmed(['amount' => 3000000, 'occurred_on' => '2026-06-20', 'category_id' => FundCategory::where('type', 'income')->orderByDesc('id')->value('id')]);
        $this->confirmed(['type' => 'expense', 'category_id' => $this->cat('expense'), 'amount' => 1500000, 'occurred_on' => '2026-06-25']);
        $this->draft(['amount' => 777777, 'occurred_on' => '2026-06-10']);
        $this->confirmed(['amount' => 4000000, 'occurred_on' => '2026-08-01']);                     // sau kỳ

        $r = app(FundLedgerService::class)->report('2026-06-01', '2026-06-30');
        $this->assertSame([10000000, 5000000, 1500000, 13500000], [$r['opening'], $r['income'], $r['expense'], $r['closing']]);
        $this->assertCount(3, $r['by_category']);

        $this->actingAs($this->admin)->get('/fund/reports?from=2026-06-01&to=2026-06-30')->assertOk()->assertSee('13.500.000')->assertSee('5.000.000');
        $this->get('/fund/reports?from=2026-06-30&to=2026-06-01')->assertSessionHasErrors('to');
        $this->get('/fund/reports?from=abc')->assertSessionHasErrors('from');
    }

    public function test_excel_export_content_and_formula_injection_guard(): void
    {
        $this->confirmed(['amount' => 2500000, 'description' => '=HYPERLINK("http://evil","x")', 'counterparty_name' => '@cmd', 'occurred_on' => '2026-06-05']);
        $res = $this->actingAs($this->admin)->get('/fund/reports/export?from=2026-01-01&to=2026-12-31')->assertOk();
        $this->assertStringContainsString('spreadsheetml', $res->headers->get('content-type'));

        $path = tempnam(sys_get_temp_dir(), 'fx').'.xlsx';
        file_put_contents($path, $res->streamedContent());
        $ws = IOFactory::load($path)->getActiveSheet();
        $cells = collect($ws->toArray())->flatten()->filter()->values();

        $this->assertTrue($cells->contains('PT-2026-0001'));
        $this->assertTrue($cells->contains(2500000));
        $this->assertTrue($cells->contains("'=HYPERLINK(\"http://evil\",\"x\")"));
        $this->assertTrue($cells->contains("'@cmd"));
        foreach ($ws->getCellCollection()->getCoordinates() as $coord) {
            $this->assertNotSame('f', $ws->getCell($coord)->getDataType());
        }
    }

    public function test_pages_render_responsively_and_forms_are_mobile_friendly(): void
    {
        $this->confirmed();
        $this->actingAs($this->admin);
        $this->get('/fund/transactions')->assertSee('nh-list__row', false)->assertSee('nh-segment', false);
        $this->get('/fund/transactions/create')->assertSee('nh-form-actions', false)->assertSee('inputmode="numeric"', false);
        $this->get('/')->assertSee('Quỹ họ');
    }

    public function test_index_has_constant_query_count(): void
    {
        $this->actingAs($this->admin);
        $this->confirmed();
        $this->get('/fund/transactions');
        DB::enableQueryLog();
        $this->get('/fund/transactions');
        $few = count(DB::getQueryLog());

        foreach (range(1, 12) as $i) {
            $this->confirmed(['amount' => 1000 * $i]);
        }
        DB::flushQueryLog();
        $this->get('/fund/transactions');
        $this->assertSame($few, count(DB::getQueryLog()));
    }
}
