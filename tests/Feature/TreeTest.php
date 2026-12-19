<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\FamilyChild;
use App\Models\Member;
use App\Models\User;
use App\Services\TreeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class TreeTest extends TestCase
{
    use RefreshDatabase;

    private function m(string $name, array $o = []): Member
    {
        return Member::factory()->create(['full_name' => $name] + $o);
    }

    private function fam(?Member $h, ?Member $w, array $kids = [], array $o = []): Family
    {
        $f = Family::create(['husband_id' => $h?->id, 'wife_id' => $w?->id] + $o);
        foreach ($kids as $i => $k) {
            [$kid, $rel] = is_array($k) ? $k : [$k, 'biological'];
            FamilyChild::create(['family_id' => $f->id, 'child_id' => $kid->id, 'relation' => $rel, 'birth_order' => $i + 1]);
        }

        return $f;
    }

    public function test_guest_is_redirected_and_member_can_view(): void
    {
        $this->get('/tree')->assertRedirect('/login');
        $this->get('/tree/data')->assertRedirect('/login');
        $this->get('/tree/search?q=an')->assertRedirect('/login');

        $member = User::factory()->create();
        $this->m('Tổ', ['generation' => 1]);
        $this->actingAs($member)->get('/tree')->assertOk()->assertSee('data-tree-svg', false);
        $this->getJson('/tree/data')->assertOk();
        $this->getJson('/tree/search?q=to')->assertOk();
        $this->getJson('/members/search?q=to')->assertForbidden(); // tìm để gắn quan hệ vẫn chỉ quản trị
    }

    public function test_empty_tree_does_not_crash(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/tree')->assertOk()->assertSee('Chưa có thành viên');
        $this->getJson('/tree/data')->assertOk()->assertJson(['root' => null]);
    }

    public function test_default_root_is_the_founder_not_an_in_law_or_a_descendant(): void
    {
        $to = $this->m('Thủy tổ', ['generation' => 1, 'gender' => 'male']);
        $vo = $this->m('Vợ tổ', ['generation' => 1, 'gender' => 'female', 'is_in_law' => true]);
        $con = $this->m('Con', ['generation' => 2]);
        $this->fam($to, $vo, [$con]);
        $this->m('Người lẻ', ['generation' => 1]); // không có gia đình: không được chọn

        $this->actingAs(User::factory()->create())->getJson('/tree/data')->assertJsonPath('root.id', $to->uuid);
    }

    public function test_tree_structure_remarriage_adoption_and_spouses(): void
    {
        $to = $this->m('Tổ', ['generation' => 1, 'gender' => 'male']);
        $v1 = $this->m('Vợ cả', ['gender' => 'female', 'is_in_law' => true]);
        $v2 = $this->m('Vợ hai', ['gender' => 'female', 'is_in_law' => true]);
        $c1 = $this->m('Con ruột');
        $c2 = $this->m('Con nuôi');
        $this->fam($to, $v1, [$c1], ['sort_order' => 1, 'end_reason' => 'death']);
        $this->fam($to, $v2, [[$c2, 'adopted']], ['sort_order' => 2]);

        $root = $this->actingAs(User::factory()->create())->getJson('/tree/data?depth=3')->json('root');

        $this->assertSame(['Vợ cả', 'Vợ hai'], array_column($root['spouses'], 'name'));
        $this->assertSame('Góa (một bên mất)', $root['spouses'][0]['ended']);
        $this->assertSame(['Con ruột', 'Con nuôi'], array_column($root['children'], 'name'));
        $this->assertSame(['biological', 'adopted'], array_column($root['children'], 'relation'));
    }

    public function test_depth_limits_levels_and_flags_more_branches(): void
    {
        [$a, $b, $c, $d] = [$this->m('A'), $this->m('B'), $this->m('C'), $this->m('D')];
        $this->fam($a, null, [$b]);
        $this->fam($b, null, [$c]);
        $this->fam($c, null, [$d]);
        $this->actingAs(User::factory()->create());

        $root = $this->getJson("/tree/data?root={$a->uuid}&depth=1")->json('root');
        $this->assertSame('B', $root['children'][0]['name']);
        $this->assertSame([], $root['children'][0]['children']);
        $this->assertTrue($root['children'][0]['has_more']);
        $this->assertFalse($root['has_more']);

        $sub = $this->getJson("/tree/data?root={$b->uuid}&depth=5")->json('root');
        $this->assertSame('D', $sub['children'][0]['children'][0]['name']);
        $this->assertFalse($sub['children'][0]['children'][0]['has_more']);
    }

    public function test_person_reachable_twice_is_not_expanded_again_and_cycles_terminate(): void
    {
        $a = $this->m('A');
        $b = $this->m('B');
        $this->fam($a, null, [$b]);
        $this->fam($b, null, [$a]); // vòng chèn thẳng qua model

        $this->actingAs(User::factory()->create());
        $root = $this->getJson("/tree/data?root={$a->uuid}&depth=8")->assertOk()->json('root');
        $this->assertTrue($root['children'][0]['children'][0]['dup']);
        $this->assertSame([], $root['children'][0]['children'][0]['children']);
    }

    public function test_validation_and_unknown_root(): void
    {
        $this->actingAs(User::factory()->create());
        $this->m('X');
        $this->getJson('/tree/data?depth=99')->assertStatus(422);
        $this->getJson('/tree/data?root=abc')->assertStatus(422);
        $this->getJson('/tree/data?root='.Str::uuid())->assertNotFound();
        $this->get('/tree?root='.Str::uuid())->assertNotFound();
        $this->getJson('/tree/data?depth=-1')->assertStatus(422);
    }

    public function test_tree_json_never_contains_private_fields(): void
    {
        $to = $this->m('Tổ', ['phone' => '0911000111', 'email' => 'secret@example.com', 'address' => 'Số 9 Phố Bí Mật', 'biography' => 'Tiểu sử riêng', 'hometown' => 'Quê riêng', 'birth_date' => '1980-05-05', 'birth_precision' => 'day', 'status' => 'living']);
        $kid = $this->m('Con', ['phone' => '0922000222']);
        $this->fam($to, null, [$kid]);

        $body = $this->actingAs(User::factory()->create())->getJson('/tree/data')->getContent();
        foreach (['0911000111', 'secret@example.com', 'Bí Mật', 'Tiểu sử riêng', 'Quê riêng', '1980-05-05', '0922000222', 'phone', 'email', 'address', '"id":1'] as $leak) {
            $this->assertStringNotContainsString($leak, $body);
        }
        $this->assertStringContainsString('"years":"1980"', $body);
    }

    public function test_deleted_members_are_left_out_of_the_tree(): void
    {
        $a = $this->m('A');
        $gone = $this->m('Đã xóa');
        $this->fam($a, null, [$gone]);
        $gone->delete();

        $this->actingAs(User::factory()->create())->getJson('/tree/data')->assertJsonPath('root.children', []);
    }

    public function test_top_ancestor_walks_up_biological_parents(): void
    {
        [$ong, $cha, $con] = [$this->m('Ông'), $this->m('Cha'), $this->m('Con')];
        $this->fam($ong, null, [$cha]);
        $this->fam($cha, null, [$con]);

        $this->assertTrue(app(TreeService::class)->topAncestor($con)->is($ong));
    }

    public function test_tree_query_count_does_not_grow_with_members_and_is_fast_for_5000_people(): void
    {
        $now = now()->toDateTimeString();
        $gens = [1, 6, 36, 216, 1296, 3445]; // 5000 người
        $prev = [];
        $rows = 0;
        foreach ($gens as $g => $count) {
            $ids = [];
            for ($i = 0; $i < $count; $i++) {
                $ids[] = DB::table('members')->insertGetId([
                    'uuid' => (string) Str::uuid(), 'full_name' => "Người $g-$i", 'search_name' => "nguoi $g $i",
                    'gender' => 'male', 'generation' => $g + 1, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            $rows += $count;
            if ($prev) {
                $famByParent = [];
                foreach ($ids as $i => $childId) {
                    $parent = $prev[$i % count($prev)];
                    $famByParent[$parent] ??= DB::table('families')->insertGetId(['uuid' => (string) Str::uuid(), 'husband_id' => $parent, 'created_at' => $now, 'updated_at' => $now]);
                    DB::table('family_children')->insert(['family_id' => $famByParent[$parent], 'child_id' => $childId, 'created_at' => $now, 'updated_at' => $now]);
                }
            }
            $prev = $ids;
        }
        $this->assertSame(5000, $rows);

        $this->actingAs(User::factory()->create());
        DB::enableQueryLog();
        $start = microtime(true);
        $res = $this->getJson('/tree/data?depth=4')->assertOk();
        $elapsed = microtime(true) - $start;
        $queries = count(DB::getQueryLog());

        $this->assertLessThan(25, $queries);
        $this->assertLessThan(2.0, $elapsed, "Tải nhánh quá chậm: {$elapsed}s");
        $this->assertGreaterThan(1000, substr_count($res->getContent(), '"spouses"'));

        $sub = $this->getJson('/tree/data?root='.Member::where('full_name', 'Người 2-0')->value('uuid').'&depth=2')->assertOk();
        $this->assertNotEmpty($sub->json('root.children'));
    }

    public function test_navigation_and_empty_state_markup(): void
    {
        $this->actingAs(User::factory()->create())->get('/')->assertSee('Cây gia phả');
    }

    public function test_hall_header_uses_root_surname_escaped_and_has_legend(): void
    {
        $root = $this->m('<b>Lê</b> Văn Tổ');
        $this->fam($root, null, [$this->m('Lê Văn Con')]);

        $this->actingAs(User::factory()->create())->get('/tree')
            ->assertOk()->assertSee('nhTitleArc', false)->assertSee('GIA PHẢ DÒNG HỌ')->assertSee('hall-gate.webp', false)->assertSee('Chú giải')->assertSee('data-tree-print', false)->assertSee('In ngày '.now()->format('d/m/Y'))->assertSee('nh-hall', false)
            ->assertDontSee('<b>Lê</b>', false)->assertDontSee('<B>LÊ</B>', false);
    }

    public function test_spouses_are_listed_with_status_even_on_the_last_loaded_level(): void
    {
        $to = $this->m('Tổ', ['generation' => 1]);
        $vo = $this->m('Vợ sống', ['gender' => 'female', 'status' => 'living', 'is_in_law' => true]);
        $mat = $this->m('Vợ mất', ['gender' => 'female', 'status' => 'deceased', 'is_in_law' => true]);
        $con = $this->m('Con', ['generation' => 2]);
        $this->fam($to, $vo, [$con]);
        $this->fam($to, $mat, [], ['sort_order' => 2]);

        // depth=0: chỉ gốc, nhưng vẫn phải có vợ/chồng và cờ còn nhánh.
        $this->actingAs(User::factory()->create())
            ->getJson("/tree/data?root={$to->uuid}&depth=0")
            ->assertOk()
            ->assertJsonPath('root.has_more', true)
            ->assertJsonCount(2, 'root.spouses')
            ->assertJsonPath('root.spouses.0.deceased', false)
            ->assertJsonPath('root.spouses.1.deceased', true);
    }
}
