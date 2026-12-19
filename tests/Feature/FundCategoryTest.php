<?php

namespace Tests\Feature;

use App\Models\FundCategory;
use App\Models\FundTransaction;
use App\Models\User;
use App\Services\FundLedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FundCategoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    private function used(FundCategory $c): void
    {
        app(FundLedgerService::class)->createDraft($this->admin, ['type' => $c->type->value, 'category_id' => $c->id, 'amount' => 1000, 'occurred_on' => '2026-12-01']);
    }

    public function test_guest_member_admin(): void
    {
        $c = FundCategory::first();
        $this->get('/fund/categories')->assertRedirect('/login');

        $this->actingAs(User::factory()->create());
        $this->get('/fund/categories')->assertForbidden();
        $this->post('/fund/categories', ['type' => 'income', 'name' => 'X'])->assertForbidden();
        $this->put("/fund/categories/{$c->id}", ['name' => 'Y'])->assertForbidden();
        $this->delete("/fund/categories/{$c->id}")->assertForbidden();
        $this->assertSame(0, FundCategory::where('name', 'X')->count());

        $this->actingAs($this->admin)->get('/fund/categories')->assertOk()->assertSee($c->name)->assertSee('nh-table-stack', false);
    }

    public function test_create_trims_and_logs_and_new_category_is_selectable(): void
    {
        $this->actingAs($this->admin)->post('/fund/categories', ['type' => 'income', 'name' => '  Lì xì   đầu năm '])->assertSessionHasNoErrors();
        $c = FundCategory::where('name', 'Lì xì đầu năm')->firstOrFail();
        $this->assertTrue($c->is_active);
        $this->assertDatabaseHas('activity_logs', ['event' => 'fund.category_created']);
        $this->get('/fund/transactions/create')->assertSee('Lì xì đầu năm');
    }

    public function test_validation_unique_per_type_and_type_immutable(): void
    {
        $this->actingAs($this->admin);
        $existing = FundCategory::where('type', 'income')->first();

        $this->post('/fund/categories', ['type' => 'income', 'name' => $existing->name])->assertSessionHasErrors('name');
        $this->post('/fund/categories', ['type' => 'expense', 'name' => $existing->name])->assertSessionHasNoErrors();   // khác loại thì được
        $this->post('/fund/categories', ['type' => 'income', 'name' => ''])->assertSessionHasErrors('name');
        $this->post('/fund/categories', ['type' => 'income', 'name' => str_repeat('a', 101)])->assertSessionHasErrors('name');
        $this->post('/fund/categories', ['type' => 'bad', 'name' => 'Z'])->assertSessionHasErrors('type');

        $this->put("/fund/categories/{$existing->id}", ['name' => $existing->name, 'type' => 'expense'])->assertSessionHasErrors('type');
        $other = FundCategory::where('type', 'income')->where('id', '!=', $existing->id)->first();
        $this->put("/fund/categories/{$existing->id}", ['name' => $other->name])->assertSessionHasErrors('name');
        $this->assertSame('income', $existing->fresh()->type->value);
    }

    public function test_rename_and_deactivate_hides_from_new_entry_but_keeps_old_transactions(): void
    {
        $c = FundCategory::where('type', 'income')->first();
        $this->used($c);
        $this->actingAs($this->admin);

        $this->put("/fund/categories/{$c->id}", ['name' => 'Tên mới', 'is_active' => 0])->assertSessionHasNoErrors();
        $c->refresh();
        $this->assertSame(['Tên mới', false], [$c->name, $c->is_active]);
        $this->assertDatabaseHas('activity_logs', ['event' => 'fund.category_updated']);

        $this->get('/fund/transactions/create')->assertDontSee('Tên mới');
        $this->post('/fund/transactions', ['type' => 'income', 'category_id' => $c->id, 'amount' => '1000', 'occurred_on' => '2026-12-01'])->assertSessionHasErrors('category_id');
        $this->assertSame($c->id, FundTransaction::first()->category_id);
        $this->get('/fund/transactions')->assertSee('Tên mới');
    }

    public function test_delete_only_when_unused(): void
    {
        $used = FundCategory::where('type', 'income')->first();
        $free = FundCategory::where('type', 'expense')->first();
        $this->used($used);
        $this->actingAs($this->admin);

        $this->delete("/fund/categories/{$used->id}")->assertSessionHasErrors('category');
        $this->assertNotNull($used->fresh());

        $this->delete("/fund/categories/{$free->id}")->assertSessionHasNoErrors();
        $this->assertNull(FundCategory::find($free->id));
        $this->assertDatabaseHas('activity_logs', ['event' => 'fund.category_deleted']);
    }

    public function test_xss_in_name_is_escaped(): void
    {
        $this->actingAs($this->admin)->post('/fund/categories', ['type' => 'income', 'name' => '<script>alert(1)</script>']);
        $this->get('/fund/categories')->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/fund/transactions/create')->assertDontSee('<script>alert(1)</script>', false);
    }
}
