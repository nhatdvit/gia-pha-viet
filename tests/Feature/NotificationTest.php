<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Post;
use App\Models\User;
use App\Notifications\AppNotice;
use App\Services\Notifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private function notice(string $title = 'Tiêu đề', ?string $url = '/posts', ?string $key = null): AppNotice
    {
        return new AppNotice('post', $title, 'Nội dung', $url, 'bi-newspaper', $key);
    }

    public function test_guest_is_redirected(): void
    {
        $this->get('/notifications')->assertRedirect('/login');
        $this->post('/notifications/read-all')->assertRedirect('/login');
    }

    public function test_bell_shows_unread_count_and_list(): void
    {
        $user = User::factory()->create();
        $user->notify($this->notice('Bài <b>mới</b>'));
        $user->notify($this->notice('Bài hai'));

        $this->actingAs($user)->get('/')->assertSee('nh-bell__badge', false)->assertSee('2 chưa đọc');
        $this->get('/notifications')->assertOk()->assertSee('Bài hai')
            ->assertSee('Bài &lt;b&gt;mới&lt;/b&gt;', false)->assertDontSee('<b>mới</b>', false);
    }

    public function test_no_badge_when_everything_is_read(): void
    {
        $user = User::factory()->create();
        $user->notify($this->notice());

        $this->actingAs($user)->post('/notifications/read-all')->assertRedirect();
        $this->assertSame(0, $user->unreadNotifications()->count());
        $this->get('/')->assertDontSee('nh-bell__badge', false);
    }

    public function test_reading_marks_read_and_redirects_to_internal_url_only(): void
    {
        $user = User::factory()->create();
        $user->notify($this->notice('A', '/posts'));
        $user->notify($this->notice('B', 'https://evil.example/phish'));
        $user->notify($this->notice('C', '//evil.example'));
        $ids = $user->notifications()->orderBy('created_at')->pluck('id', 'data');

        $this->actingAs($user);
        foreach ($user->notifications as $n) {
            $expected = ($n->data['url'] === '/posts') ? '/posts' : '/notifications';
            $this->post("/notifications/{$n->id}/read")->assertRedirect($expected);
        }
        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    public function test_cannot_read_someone_elses_notification(): void
    {
        $owner = User::factory()->create();
        $owner->notify($this->notice());
        $id = $owner->notifications()->first()->id;

        $this->actingAs(User::factory()->create())->post("/notifications/{$id}/read")->assertNotFound();
        $this->assertSame(1, $owner->unreadNotifications()->count());
        $this->get('/notifications')->assertDontSee('Tiêu đề');
    }

    public function test_notifier_skips_actor_disabled_users_and_duplicates(): void
    {
        $actor = User::factory()->admin()->create();
        $a = User::factory()->create();
        $disabled = User::factory()->create(['status' => 'disabled']);

        $n = app(Notifier::class);
        $this->assertSame(1, $n->broadcast($this->notice(key: 'k1'), $actor));
        $this->assertSame(1, $a->notifications()->count());
        $this->assertSame(0, $actor->notifications()->count());
        $this->assertSame(0, $disabled->notifications()->count());

        $n->broadcast($this->notice(key: 'k1'), $actor); // cùng khóa: không gửi lại
        $this->assertSame(1, $a->notifications()->count());
    }

    public function test_publishing_a_post_notifies_other_users_not_the_author(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $post = Post::create(['title' => 'Họp họ cuối năm', 'body' => 'Nội dung', 'status' => 'draft', 'created_by' => $admin->id]);

        $this->actingAs($admin)->post("/posts/{$post->uuid}/publish")->assertRedirect();

        $this->assertSame(1, $member->notifications()->count());
        $this->assertSame(0, $admin->notifications()->count());
        $this->assertStringContainsString('Họp họ cuối năm', $member->notifications()->first()->data['title']);
    }

    public function test_reminder_command_notifies_once_per_day_and_lead_time(): void
    {
        $user = User::factory()->create();
        Event::create(['type' => 'meeting', 'title' => 'Họp họ hôm nay', 'starts_at' => now()->setTime(20, 0), 'recurrence' => 'none']);
        Event::create(['type' => 'meeting', 'title' => 'Họp sau 3 ngày', 'starts_at' => now()->addDays(3)->setTime(9, 0), 'recurrence' => 'none']);
        Event::create(['type' => 'meeting', 'title' => 'Họp xa', 'starts_at' => now()->addDays(10), 'recurrence' => 'none']);

        $this->artisan('reminders:send')->assertSuccessful();
        $titles = $user->notifications()->get()->pluck('data.title')->all();
        $this->assertCount(2, $titles);
        $this->assertContains('Họp họ hôm nay – hôm nay', $titles);
        $this->assertContains('Họp sau 3 ngày – sau 3 ngày', $titles);

        $this->artisan('reminders:send')->assertSuccessful();
        $this->assertSame(2, $user->notifications()->count());
    }
}
