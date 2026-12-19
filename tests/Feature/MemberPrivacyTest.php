<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private function living(array $o = []): Member
    {
        return Member::factory()->create($o + [
            'phone' => '0911000111', 'email' => 'private@example.com', 'address' => '12 Phố Cổ', 'birth_date' => '1980-05-17', 'birth_precision' => 'day',
        ]);
    }

    private function secrets(): array
    {
        return ['0911000111', 'private@example.com', '12 Phố Cổ'];
    }

    public function test_other_members_cannot_see_private_fields_of_a_living_person(): void
    {
        $m = $this->living();
        $this->actingAs(User::factory()->create());

        $response = $this->get("/members/{$m->uuid}")->assertOk()->assertSee('Thông tin liên hệ được giữ riêng tư');
        foreach ($this->secrets() as $s) {
            $response->assertDontSee($s);
        }
        $response->assertSee('1980')->assertDontSee('17/05/1980');
    }

    public function test_list_never_exposes_contact_or_full_birth_date(): void
    {
        $this->living();
        $this->actingAs(User::factory()->create());

        $response = $this->get('/members');
        foreach (array_merge($this->secrets(), ['17/05/1980']) as $s) {
            $response->assertDontSee($s);
        }
    }

    public function test_admin_and_self_can_see_private_fields(): void
    {
        $m = $this->living();

        $this->actingAs(User::factory()->admin()->create())->get("/members/{$m->uuid}")
            ->assertSee('0911000111')->assertSee('private@example.com')->assertSee('17/05/1980');

        $self = User::factory()->create(['member_id' => $m->id]);
        $this->actingAs($self)->get("/members/{$m->uuid}")->assertSee('0911000111')->assertSee('17/05/1980');
    }

    public function test_sharing_with_clan_reveals_contacts_but_never_for_minors(): void
    {
        $adult = $this->living(['privacy_level' => 'clan']);
        $minor = $this->living(['privacy_level' => 'clan', 'phone' => '0922333444', 'birth_date' => now()->subYears(10)->toDateString(), 'birth_precision' => 'day']);
        $this->actingAs(User::factory()->create());

        $this->get("/members/{$adult->uuid}")->assertSee('0911000111');
        $this->get("/members/{$minor->uuid}")->assertDontSee('0922333444');
    }

    public function test_deceased_persons_are_visible_to_the_whole_clan(): void
    {
        $m = Member::factory()->deceased(1990)->create(['address' => 'Nghĩa trang Văn Điển', 'birth_date' => '1930-04-02', 'birth_precision' => 'day', 'privacy_level' => 'private']);
        $this->actingAs(User::factory()->create());

        $this->get("/members/{$m->uuid}")->assertSee('Nghĩa trang Văn Điển')->assertSee('02/04/1930');
    }

    public function test_unauthorized_viewers_do_not_get_a_phone_link_in_html(): void
    {
        $m = $this->living();
        $this->actingAs(User::factory()->create());

        $this->get("/members/{$m->uuid}")->assertDontSee('tel:0911000111', false)->assertDontSee('mailto:private@example.com', false);
    }
}
