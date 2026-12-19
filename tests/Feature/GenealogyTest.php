<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\FamilyChild;
use App\Models\Member;
use App\Models\User;
use App\Services\GenealogyService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GenealogyTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    private function man(string $name = 'Nam', array $o = []): Member
    {
        return Member::factory()->create(['full_name' => $name, 'gender' => 'male'] + $o);
    }

    private function woman(string $name = 'Nữ', array $o = []): Member
    {
        return Member::factory()->create(['full_name' => $name, 'gender' => 'female'] + $o);
    }

    private function family(?Member $h, ?Member $w, array $o = []): Family
    {
        return Family::create(['husband_id' => $h?->id, 'wife_id' => $w?->id] + $o);
    }

    private function child(Family $f, Member $c, string $rel = 'biological'): FamilyChild
    {
        return FamilyChild::create(['family_id' => $f->id, 'child_id' => $c->id, 'relation' => $rel]);
    }

    private function spousePayload(array $o = []): array
    {
        return array_merge(['role' => 'husband', 'mode' => 'existing', 'kind' => 'marriage'], $o);
    }

    // ---------------------------------------------------------------- Vợ/chồng

    public function test_admin_adds_an_existing_spouse_with_correct_roles(): void
    {
        $an = $this->man('An', ['generation' => 3]);
        $binh = $this->woman('Bình', ['generation' => 3]);
        $this->actingAs($this->admin);

        $this->post("/members/{$an->uuid}/spouses", $this->spousePayload(['spouse_uuid' => $binh->uuid, 'start_year' => 1990]))->assertSessionHasNoErrors();

        $f = Family::firstOrFail();
        $this->assertSame([$an->id, $binh->id], [$f->husband_id, $f->wife_id]);
        $this->assertSame(1990, $f->start_year);
        $this->assertDatabaseHas('activity_logs', ['event' => 'relation.spouse_added', 'subject_id' => $an->id]);

        // role = wife: người đang xem là vợ
        $chi = $this->woman('Chi');
        $dung = $this->man('Dũng');
        $this->post("/members/{$chi->uuid}/spouses", $this->spousePayload(['role' => 'wife', 'spouse_uuid' => $dung->uuid]));
        $this->assertDatabaseHas('families', ['husband_id' => $dung->id, 'wife_id' => $chi->id]);
    }

    public function test_remarriage_creates_ordered_families(): void
    {
        $an = $this->man('An');
        $binh = $this->woman('Bình');
        $chi = $this->woman('Chi');
        $this->actingAs($this->admin);

        $this->post("/members/{$an->uuid}/spouses", $this->spousePayload(['spouse_uuid' => $binh->uuid, 'end_year' => 2000, 'end_reason' => 'death']));
        $this->post("/members/{$an->uuid}/spouses", $this->spousePayload(['spouse_uuid' => $chi->uuid, 'start_year' => 2002]));

        $this->assertSame([1, 2], Family::orderBy('id')->pluck('sort_order')->all());
        $this->get("/members/{$an->uuid}")->assertSee('Bình')->assertSee('Chi')->assertSee('Lần 2')->assertSee('Góa (một bên mất)');
    }

    public function test_spouse_validation_and_duplicates(): void
    {
        $an = $this->man('An');
        $binh = $this->woman('Bình');
        $this->actingAs($this->admin);

        $this->post("/members/{$an->uuid}/spouses", $this->spousePayload(['spouse_uuid' => $an->uuid]))->assertSessionHasErrors('relation');
        $this->post("/members/{$an->uuid}/spouses", $this->spousePayload(['spouse_uuid' => 'not-a-uuid']))->assertSessionHasErrors('spouse_uuid');
        $this->post("/members/{$an->uuid}/spouses", $this->spousePayload(['mode' => 'existing']))->assertSessionHasErrors('spouse_uuid');
        $this->post("/members/{$an->uuid}/spouses", $this->spousePayload(['role' => 'alien', 'spouse_uuid' => $binh->uuid]))->assertSessionHasErrors('role');
        $this->post("/members/{$an->uuid}/spouses", $this->spousePayload(['spouse_uuid' => $binh->uuid, 'start_year' => 2000, 'end_year' => 1990]))->assertSessionHasErrors('end_year');
        $this->assertSame(0, Family::count());

        $this->post("/members/{$an->uuid}/spouses", $this->spousePayload(['spouse_uuid' => $binh->uuid]))->assertSessionHasNoErrors();
        $this->post("/members/{$an->uuid}/spouses", $this->spousePayload(['spouse_uuid' => $binh->uuid]))->assertSessionHasErrors('relation');
        $this->assertSame(1, Family::count());
    }

    public function test_deleted_members_cannot_be_chosen(): void
    {
        $an = $this->man('An');
        $gone = $this->woman('Đã xóa');
        $gone->delete();
        $this->actingAs($this->admin);

        $this->post("/members/{$an->uuid}/spouses", $this->spousePayload(['spouse_uuid' => $gone->uuid]))->assertSessionHasErrors('spouse_uuid');
    }

    public function test_quick_create_new_spouse_is_in_law_in_same_generation(): void
    {
        $an = $this->man('An', ['generation' => 4]);
        $this->actingAs($this->admin);

        $this->post("/members/{$an->uuid}/spouses", $this->spousePayload(['mode' => 'new', 'new_full_name' => 'Lê Thị Hoa', 'new_birth_year' => 1985]))->assertSessionHasNoErrors();

        $wife = Member::where('full_name', 'Lê Thị Hoa')->firstOrFail();
        $this->assertSame('female', $wife->gender->value);
        $this->assertTrue($wife->is_in_law);
        $this->assertSame(4, $wife->generation);
        $this->assertSame('1985', $wife->birthLabel());
        $this->assertDatabaseHas('families', ['husband_id' => $an->id, 'wife_id' => $wife->id]);
        $this->post("/members/{$an->uuid}/spouses", $this->spousePayload(['mode' => 'new']))->assertSessionHasErrors('new_full_name');
    }

    public function test_unknown_spouse_creates_a_single_partner_family(): void
    {
        $an = $this->man('An');
        $this->actingAs($this->admin)->post("/members/{$an->uuid}/spouses", $this->spousePayload(['mode' => 'unknown', 'kind' => 'unknown']))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('families', ['husband_id' => $an->id, 'wife_id' => null]);
    }

    public function test_spouse_warnings_are_shown_but_not_blocking(): void
    {
        $an = $this->man('An', ['generation' => 2]);
        $binh = $this->woman('Bình', ['generation' => 5]);
        $this->actingAs($this->admin);

        $this->post("/members/{$an->uuid}/spouses", $this->spousePayload(['spouse_uuid' => $binh->uuid]))
            ->assertSessionHas('warnings', fn ($w) => str_contains($w[0], 'khác đời'));
        $this->assertSame(1, Family::count());
    }

    // ---------------------------------------------------------------- Con

    public function test_add_existing_and_new_child_to_a_family(): void
    {
        $an = $this->man('An', ['generation' => 3]);
        $binh = $this->woman('Bình', ['generation' => 3]);
        $f = $this->family($an, $binh);
        $kid = $this->man('Con có sẵn', ['generation' => 4]);
        $this->actingAs($this->admin);

        $this->post("/families/{$f->uuid}/children", ['mode' => 'existing', 'child_uuid' => $kid->uuid, 'relation' => 'biological'])->assertSessionHasNoErrors();
        $this->post("/families/{$f->uuid}/children", ['mode' => 'new', 'new_full_name' => 'Con mới', 'new_gender' => 'female', 'new_birth_year' => 2010, 'relation' => 'biological'])->assertSessionHasNoErrors();

        $new = Member::where('full_name', 'Con mới')->firstOrFail();
        $this->assertSame(4, $new->generation);
        $this->assertSame('female', $new->gender->value);
        $this->assertSame([1, 2], $f->children()->pluck('birth_order')->all());
        $this->assertFalse($new->is_in_law);
    }

    public function test_a_person_has_at_most_one_biological_family_but_can_be_adopted_elsewhere(): void
    {
        $f1 = $this->family($this->man('Cha1'), $this->woman('Mẹ1'));
        $f2 = $this->family($this->man('Cha2'), $this->woman('Mẹ2'));
        $kid = $this->man('Con');
        $this->actingAs($this->admin);

        $this->post("/families/{$f1->uuid}/children", ['mode' => 'existing', 'child_uuid' => $kid->uuid, 'relation' => 'biological'])->assertSessionHasNoErrors();
        $this->post("/families/{$f2->uuid}/children", ['mode' => 'existing', 'child_uuid' => $kid->uuid, 'relation' => 'biological'])->assertSessionHasErrors('relation');
        $this->post("/families/{$f2->uuid}/children", ['mode' => 'existing', 'child_uuid' => $kid->uuid, 'relation' => 'adopted'])->assertSessionHasNoErrors();
        $this->post("/families/{$f2->uuid}/children", ['mode' => 'existing', 'child_uuid' => $kid->uuid, 'relation' => 'adopted'])->assertSessionHasErrors('relation');

        $this->assertSame(2, FamilyChild::where('child_id', $kid->id)->count());
    }

    public function test_cannot_add_a_partner_or_an_ancestor_as_child(): void
    {
        $ong = $this->man('Ông');
        $cha = $this->man('Cha');
        $con = $this->man('Con');
        $fOng = $this->family($ong, null);
        $fCha = $this->family($cha, null);
        $this->child($fOng, $cha);
        $this->child($fCha, $con);
        $this->actingAs($this->admin);

        // chính cha/mẹ của gia đình
        $this->post("/families/{$fCha->uuid}/children", ['mode' => 'existing', 'child_uuid' => $cha->uuid, 'relation' => 'adopted'])->assertSessionHasErrors('relation');
        // tổ tiên không thể làm con của hậu duệ (vòng)
        $this->post("/families/{$fCha->uuid}/children", ['mode' => 'existing', 'child_uuid' => $ong->uuid, 'relation' => 'adopted'])->assertSessionHasErrors('relation');
        $fCon = $this->family($con, null);
        $this->post("/families/{$fCon->uuid}/children", ['mode' => 'existing', 'child_uuid' => $ong->uuid, 'relation' => 'adopted'])->assertSessionHasErrors('relation');

        $this->assertSame(0, FamilyChild::where('child_id', $ong->id)->count());
    }

    public function test_child_warnings_for_birth_year_and_generation(): void
    {
        $cha = $this->man('Cha', ['generation' => 3, 'birth_date' => '1980-01-01', 'birth_precision' => 'year']);
        $f = $this->family($cha, null);
        $kid = $this->man('Con', ['generation' => 7, 'birth_date' => '1970-01-01', 'birth_precision' => 'year']);
        $this->actingAs($this->admin);

        $r = $this->post("/families/{$f->uuid}/children", ['mode' => 'existing', 'child_uuid' => $kid->uuid, 'relation' => 'biological']);

        $r->assertSessionHasNoErrors();
        $warnings = session('warnings');
        $this->assertCount(2, $warnings);
        $this->assertSame(1, FamilyChild::count());
    }

    public function test_add_parents_creates_or_reuses_the_family(): void
    {
        $cha = $this->man('Cha');
        $me = $this->woman('Mẹ');
        $a = $this->man('Anh');
        $b = $this->woman('Em');
        $this->actingAs($this->admin);

        $this->post("/members/{$a->uuid}/parents", ['father_uuid' => $cha->uuid, 'mother_uuid' => $me->uuid, 'relation' => 'biological'])->assertSessionHasNoErrors();
        $this->post("/members/{$b->uuid}/parents", ['father_uuid' => $cha->uuid, 'mother_uuid' => $me->uuid, 'relation' => 'biological'])->assertSessionHasNoErrors();

        $this->assertSame(1, Family::count());
        $this->assertSame(2, FamilyChild::count());

        $this->get("/members/{$a->uuid}")->assertSee('Cha:', false)->assertSee('Em');   // anh chị em
    }

    public function test_add_parents_with_only_father_and_validation(): void
    {
        $cha = $this->man('Cha');
        $kid = $this->man('Con');
        $this->actingAs($this->admin);

        $this->post("/members/{$kid->uuid}/parents", ['father_uuid' => $cha->uuid, 'relation' => 'biological'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('families', ['husband_id' => $cha->id, 'wife_id' => null]);

        $this->post("/members/{$kid->uuid}/parents", ['relation' => 'adopted'])->assertSessionHasErrors(['father_uuid', 'mother_uuid']);
        $x = $this->man('X');
        $this->post("/members/{$x->uuid}/parents", ['father_uuid' => $x->uuid, 'relation' => 'biological'])->assertSessionHasErrors('relation');
        $this->post("/members/{$x->uuid}/parents", ['father_uuid' => $cha->uuid, 'mother_uuid' => $cha->uuid, 'relation' => 'biological'])->assertSessionHasErrors('relation');
    }

    public function test_member_without_known_parents_is_valid(): void
    {
        $tho = $this->man('Thủy tổ');
        $this->actingAs($this->admin)->get("/members/{$tho->uuid}")->assertOk()->assertSee('Chưa có thông tin cha mẹ');
        $this->assertSame(0, FamilyChild::where('child_id', $tho->id)->count());
    }

    // ---------------------------------------------------------------- Sửa / xóa

    public function test_update_family_and_delete_family_keep_members(): void
    {
        $an = $this->man('An');
        $binh = $this->woman('Bình');
        $kid = $this->man('Con');
        $f = $this->family($an, $binh, ['start_year' => 1990]);
        $this->child($f, $kid);
        $this->actingAs($this->admin);

        $this->put("/families/{$f->uuid}", ['kind' => 'marriage', 'start_year' => 1990, 'end_year' => 2005, 'end_reason' => 'divorce', 'note' => 'Ghi chú'])->assertSessionHasNoErrors();
        $this->assertSame('divorce', $f->fresh()->end_reason->value);
        $this->assertDatabaseHas('activity_logs', ['event' => 'relation.family_updated']);

        $this->put("/families/{$f->uuid}", ['kind' => 'marriage', 'start_year' => 2000, 'end_year' => 1990])->assertSessionHasErrors('end_year');

        $this->delete("/families/{$f->uuid}")->assertSessionHasNoErrors();
        $this->assertSame(0, Family::count());
        $this->assertSame(0, FamilyChild::count());
        $this->assertSame(3, Member::count());
        $this->assertDatabaseHas('activity_logs', ['event' => 'relation.family_deleted']);
    }

    public function test_remove_child_link_even_if_child_was_soft_deleted(): void
    {
        $f = $this->family($this->man('Cha'), null);
        $kid = $this->man('Con');
        $this->child($f, $kid);
        $kid->delete();
        $this->actingAs($this->admin);

        $this->delete("/families/{$f->uuid}/children/{$kid->uuid}")->assertSessionHasNoErrors();
        $this->assertSame(0, FamilyChild::count());
    }

    public function test_soft_deleting_a_member_preserves_relations_and_shows_deleted_label(): void
    {
        $an = $this->man('An');
        $kid = $this->man('Con Đã Xóa');
        $f = $this->family($an, null);
        $this->child($f, $kid);
        $kid->delete();
        $this->actingAs($this->admin);

        $this->assertSame(1, FamilyChild::count());
        $this->get("/members/{$an->uuid}")->assertOk()->assertSee('Con Đã Xóa (đã xóa)', false);
    }

    // ---------------------------------------------------------------- Ràng buộc DB

    public function test_database_rejects_invalid_families_even_when_service_is_bypassed(): void
    {
        $a = $this->man();

        $this->expectException(QueryException::class);
        DB::table('families')->insert(['uuid' => 'x1', 'husband_id' => null, 'wife_id' => null, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_database_rejects_same_person_as_both_partners(): void
    {
        $a = $this->man();

        $this->expectException(QueryException::class);
        DB::table('families')->insert(['uuid' => 'x2', 'husband_id' => $a->id, 'wife_id' => $a->id, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_database_rejects_two_biological_families_for_one_child(): void
    {
        $kid = $this->man();
        $f1 = $this->family($this->man('A'), null);
        $f2 = $this->family($this->man('B'), null);
        $this->child($f1, $kid);

        $this->expectException(QueryException::class);
        $this->child($f2, $kid);
    }

    // ---------------------------------------------------------------- Đồ thị (CTE)

    public function test_ancestors_and_descendants_across_generations_including_adoption(): void
    {
        [$to, $ong, $cha, $con, $chau] = [$this->man('Tổ'), $this->man('Ông'), $this->man('Cha'), $this->man('Con'), $this->man('Cháu')];
        $me = $this->woman('Mẹ');
        $nuoi = $this->man('Con nuôi');
        $this->child($this->family($to, null), $ong);
        $this->child($this->family($ong, null), $cha);
        $fCha = $this->family($cha, $me);
        $this->child($fCha, $con);
        $this->child($fCha, $nuoi, 'adopted');
        $this->child($this->family($con, null), $chau);
        $svc = app(GenealogyService::class);

        $this->assertEqualsCanonicalizing([$to->id, $ong->id, $cha->id, $me->id], $svc->ancestorIds($con->id));
        $this->assertEqualsCanonicalizing([$ong->id, $to->id], $svc->ancestorIds($cha->id));
        $this->assertEqualsCanonicalizing([$ong->id, $cha->id, $con->id, $nuoi->id, $chau->id], $svc->descendantIds($to->id));
        $this->assertSame([], $svc->ancestorIds($to->id));
        $this->assertSame([], $svc->descendantIds($chau->id));
    }

    public function test_graph_queries_terminate_even_if_data_contains_a_cycle(): void
    {
        $a = $this->man('A');
        $b = $this->man('B');
        $this->child($this->family($a, null), $b);
        $this->child($this->family($b, null), $a); // vòng, chèn thẳng qua model (bỏ qua service)
        $svc = app(GenealogyService::class);

        $this->assertEqualsCanonicalizing([$b->id], $svc->ancestorIds($a->id));
        $this->assertEqualsCanonicalizing([$b->id], $svc->descendantIds($a->id));
    }

    // ---------------------------------------------------------------- Quyền & riêng tư

    public function test_only_admin_can_change_relations(): void
    {
        $an = $this->man('An');
        $binh = $this->woman('Bình');
        $kid = $this->man('Con');
        $f = $this->family($an, null);
        $c = $this->child($f, $kid);
        $member = User::factory()->create();

        $calls = [
            ['post', "/members/{$an->uuid}/spouses", $this->spousePayload(['spouse_uuid' => $binh->uuid])],
            ['post', "/members/{$kid->uuid}/parents", ['father_uuid' => $an->uuid, 'relation' => 'adopted']],
            ['post', "/families/{$f->uuid}/children", ['mode' => 'existing', 'child_uuid' => $binh->uuid, 'relation' => 'adopted']],
            ['put', "/families/{$f->uuid}", ['kind' => 'marriage']],
            ['delete', "/families/{$f->uuid}/children/{$kid->uuid}", []],
            ['delete', "/families/{$f->uuid}", []],
            ['get', '/members/search?q=an', []],
        ];

        foreach ($calls as [$method, $uri, $data]) {
            $this->actingAs($member)->{$method}($uri, $data)->assertForbidden();
            auth()->logout();
            $this->{$method}($uri, $data)->assertRedirect('/login');
        }

        $this->assertSame(1, Family::count());
        $this->assertSame(1, FamilyChild::count());
    }

    public function test_family_urls_use_uuid_not_numeric_ids(): void
    {
        $f = $this->family($this->man('An'), null);
        $this->actingAs($this->admin)->put("/families/{$f->id}", ['kind' => 'marriage'])->assertNotFound();
    }

    public function test_search_endpoint_is_accent_insensitive_and_exposes_no_private_data(): void
    {
        $target = $this->man('Nguyễn Đức Thắng', ['phone' => '0911000111', 'email' => 'secret@example.com', 'address' => 'Số 1 Hàng Bài', 'generation' => 4]);
        $this->man('Người Khác');
        $this->actingAs($this->admin);

        $res = $this->getJson('/members/search?q=nguyen duc')->assertOk();
        $res->assertJsonCount(1)->assertJsonPath('0.uuid', $target->uuid)->assertJsonPath('0.generation', 4);
        $this->assertStringNotContainsString('0911000111', $res->getContent());
        $this->assertStringNotContainsString('secret@example.com', $res->getContent());
        $this->assertStringNotContainsString('Hàng Bài', $res->getContent());
        $this->assertStringNotContainsString('"id"', $res->getContent());

        $this->getJson('/members/search?q=n')->assertExactJson([]);
        $this->getJson('/members/search?q=nguyen&exclude='.$target->uuid)->assertExactJson([]);
        $this->getJson('/members/search?q=%25%25')->assertExactJson([]);
    }

    public function test_search_endpoint_limits_results(): void
    {
        Member::factory()->count(15)->create(['full_name' => 'Trần Văn Thử']);
        $this->actingAs($this->admin)->getJson('/members/search?q=tran')->assertJsonCount(10);
    }

    public function test_show_page_has_no_n_plus_one_and_responsive_modals(): void
    {
        $an = $this->man('An');
        $this->actingAs($this->admin);
        $f1 = $this->family($an, $this->woman('V1'));
        $this->child($f1, $this->man('C1'));

        DB::enableQueryLog();
        $this->get("/members/{$an->uuid}")->assertOk();
        $few = count(DB::getQueryLog());

        foreach (range(2, 4) as $i) {
            $f = $this->family($an, $this->woman("V$i"), ['sort_order' => $i]);
            foreach (range(1, 3) as $j) {
                $this->child($f, $this->man("C$i$j"));
            }
        }
        DB::flushQueryLog();
        $res = $this->get("/members/{$an->uuid}")->assertOk();
        $many = count(DB::getQueryLog());

        $this->assertSame($few, $many);
        $res->assertSee('modal-fullscreen-sm-down', false)->assertSee('relations.child' === '' ? '' : 'Thêm con');
    }

    public function test_names_are_escaped_in_relation_blocks(): void
    {
        $an = $this->man('An');
        $bad = $this->woman('<script>alert(1)</script>');
        $this->family($an, $bad);

        $this->actingAs($this->admin)->get("/members/{$an->uuid}")->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_member_role_sees_relations_but_no_management_controls(): void
    {
        $an = $this->man('An');
        $this->family($an, $this->woman('Bình'));

        $this->actingAs(User::factory()->create())->get("/members/{$an->uuid}")
            ->assertOk()->assertSee('Bình')->assertDontSee('Thêm vợ/chồng')->assertDontSee('spouseModal', false);
    }
}
