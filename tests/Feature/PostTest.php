<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PostTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    private function makePost(array $o = []): Post
    {
        $p = new Post(array_merge(['title' => 'Họp họ', 'body' => "Dòng 1\nDòng 2", 'is_announcement' => false], $o));
        $p->created_by = $this->admin->id;
        $p->save();

        return $p;
    }

    private function published(array $o = []): Post
    {
        $p = $this->makePost($o);
        $p->status = 'published';
        $p->published_at = now()->subMinute();
        $p->save();

        return $p;
    }

    public function test_guest_member_admin_permissions(): void
    {
        $p = $this->published();
        $this->get('/posts')->assertRedirect('/login');
        $this->get("/posts/{$p->uuid}")->assertRedirect('/login');

        $this->actingAs(User::factory()->create());
        $this->get('/posts')->assertOk()->assertSee('Họp họ')->assertDontSee('Viết bài');
        $this->get('/posts/create')->assertForbidden();
        $this->post('/posts', ['title' => 'x', 'body' => 'y'])->assertForbidden();
        $this->get("/posts/{$p->uuid}/edit")->assertForbidden();
        $this->put("/posts/{$p->uuid}", ['title' => 'x', 'body' => 'y'])->assertForbidden();
        $this->delete("/posts/{$p->uuid}")->assertForbidden();
        $this->post("/posts/{$p->uuid}/publish")->assertForbidden();
        $this->post("/posts/{$p->uuid}/unpublish")->assertForbidden();
        $this->assertSame('Họp họ', $p->fresh()->title);

        $this->actingAs($this->admin)->get('/posts/create')->assertOk();
    }

    public function test_admin_creates_draft_then_publishes(): void
    {
        $this->actingAs($this->admin)->post('/posts', ['title' => 'Thông báo giỗ tổ', 'body' => 'Mời con cháu', 'is_announcement' => 1])->assertSessionHasNoErrors();
        $p = Post::firstOrFail();
        $this->assertSame('draft', $p->status);
        $this->assertTrue($p->is_announcement);

        $this->actingAs(User::factory()->create())->get('/posts')->assertDontSee('Thông báo giỗ tổ');
        $this->get("/posts/{$p->uuid}")->assertNotFound();

        $this->actingAs($this->admin)->post("/posts/{$p->uuid}/publish");
        $this->assertSame('published', $p->fresh()->status);
        $this->assertNotNull($p->fresh()->published_at);
        $this->actingAs(User::factory()->create())->get('/posts')->assertSee('Thông báo giỗ tổ');

        $this->actingAs($this->admin)->post("/posts/{$p->uuid}/unpublish");
        $this->actingAs(User::factory()->create())->get("/posts/{$p->uuid}")->assertNotFound();
        foreach (['post.created', 'post.published', 'post.unpublished'] as $e) {
            $this->assertDatabaseHas('activity_logs', ['event' => $e]);
        }
    }

    public function test_validation_and_mass_assignment_protection(): void
    {
        $this->actingAs($this->admin);
        $this->post('/posts', ['title' => '', 'body' => ''])->assertSessionHasErrors(['title', 'body']);
        $this->post('/posts', ['title' => str_repeat('a', 191), 'body' => 'x'])->assertSessionHasErrors('title');
        $this->post('/posts', ['title' => 'ok', 'body' => str_repeat('a', 20001)])->assertSessionHasErrors('body');

        $this->post('/posts', ['title' => 'Cố đăng luôn', 'body' => 'x', 'status' => 'published', 'published_at' => now()->toDateTimeString()]);
        $this->assertSame('draft', Post::firstOrFail()->status);
    }

    public function test_xss_payloads_are_escaped_everywhere(): void
    {
        $p = $this->published(['title' => '<script>alert(1)</script>', 'body' => '<img src=x onerror=alert(1)><b>đậm</b>']);
        $this->actingAs(User::factory()->create());

        foreach (['/posts', "/posts/{$p->uuid}"] as $u) {
            $this->get($u)->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<img src=x', false)->assertDontSee('<b>đậm</b>', false);
        }
        $this->get("/posts/{$p->uuid}")->assertSee('&lt;img src=x onerror=alert(1)&gt;', false);
    }

    public function test_reads_are_tracked_per_user_and_read_all_works(): void
    {
        $a = $this->published(['title' => 'Bài A']);
        $this->published(['title' => 'Bài B']);
        $u1 = User::factory()->create();
        $u2 = User::factory()->create();

        $this->actingAs($u1)->get('/posts')->assertSee('Mới');
        $this->get("/posts/{$a->uuid}");
        $this->get("/posts/{$a->uuid}");                                  // đọc lại không nhân đôi
        $this->assertSame(1, DB::table('post_reads')->where(['post_id' => $a->id, 'user_id' => $u1->id])->count());
        $this->assertSame(0, DB::table('post_reads')->where('user_id', $u2->id)->count());

        $this->actingAs($u2)->get('/posts')->assertSee('Mới');           // u2 chưa đọc gì
        $this->post('/posts/read-all');
        $this->assertSame(2, DB::table('post_reads')->where('user_id', $u2->id)->count());
        $this->get('/posts')->assertDontSee('>Mới<', false);

        $this->actingAs($this->admin)->get("/posts/{$a->uuid}")->assertSee('người đã đọc');
        $this->assertSame(3, DB::table('post_reads')->where('post_id', $a->id)->count());
    }

    public function test_draft_view_by_admin_is_not_counted_as_read_and_scheduled_posts_hidden(): void
    {
        $d = $this->makePost();
        $this->actingAs($this->admin)->get("/posts/{$d->uuid}")->assertOk()->assertSee('Nháp');
        $this->assertSame(0, DB::table('post_reads')->count());

        $f = $this->published(['title' => 'Hẹn giờ']);
        $f->published_at = now()->addDay();
        $f->save();
        $this->actingAs(User::factory()->create())->get('/posts')->assertDontSee('Hẹn giờ');
        $this->get("/posts/{$f->uuid}")->assertNotFound();
    }

    public function test_update_delete_and_uuid_urls(): void
    {
        $p = $this->published();
        $this->actingAs($this->admin);
        $this->get("/posts/{$p->id}")->assertNotFound();
        $this->put("/posts/{$p->uuid}", ['title' => 'Đã sửa', 'body' => 'nội dung mới'])->assertSessionHasNoErrors();
        $this->assertSame('Đã sửa', $p->fresh()->title);
        $this->assertSame('published', $p->fresh()->status);
        $this->delete("/posts/{$p->uuid}");
        $this->assertSoftDeleted('posts', ['id' => $p->id]);
        $this->assertDatabaseHas('activity_logs', ['event' => 'post.deleted']);
    }

    public function test_index_query_count_constant_and_mobile_markup(): void
    {
        $this->actingAs(User::factory()->create());
        $this->published();
        $this->get('/posts');
        DB::enableQueryLog();
        $this->get('/posts');
        $few = count(DB::getQueryLog());
        foreach (range(1, 10) as $i) {
            $this->published(['title' => "Bài {$i}"]);
        }
        DB::flushQueryLog();
        $this->get('/posts')->assertSee('nh-list__row', false);
        $this->assertSame($few, count(DB::getQueryLog()));
    }
}
