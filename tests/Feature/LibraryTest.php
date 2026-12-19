<?php

namespace Tests\Feature;

use App\Models\LibraryItem;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LibraryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = User::factory()->admin()->create();
    }

    private function pdf(string $name = 'gia-pha.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
    }

    private function png(string $name = 'anh.png'): UploadedFile
    {
        return UploadedFile::fake()->image($name, 40, 40);
    }

    private function upload(UploadedFile $f, array $o = []): void
    {
        $this->actingAs($this->admin)->post('/library', array_merge(['title' => 'Gia phả', 'kind' => 'genealogy_book', 'visibility' => 'members', 'allow_download' => 1, 'file' => $f], $o));
    }

    private function item(array $o = []): LibraryItem
    {
        $this->upload($this->pdf(), $o);

        return LibraryItem::latest('id')->firstOrFail();
    }

    public function test_guest_and_member_permissions(): void
    {
        $it = $this->item();
        $this->post('/logout');
        auth()->logout();

        foreach (['/library', "/library/{$it->uuid}", "/library/{$it->uuid}/file", "/library/{$it->uuid}/download"] as $u) {
            $this->get($u)->assertRedirect('/login');
        }
        $this->actingAs(User::factory()->create());
        $this->get('/library')->assertOk()->assertSee('Gia phả')->assertDontSee('Tải tư liệu lên');
        $this->get("/library/{$it->uuid}")->assertOk()->assertDontSee('Xóa');
        $this->get('/library/create')->assertForbidden();
        $this->post('/library', ['title' => 'x', 'kind' => 'other', 'visibility' => 'members', 'file' => $this->pdf()])->assertForbidden();
        $this->get("/library/{$it->uuid}/edit")->assertForbidden();
        $this->put("/library/{$it->uuid}", ['title' => 'x', 'kind' => 'other', 'visibility' => 'members'])->assertForbidden();
        $this->delete("/library/{$it->uuid}")->assertForbidden();
        $this->assertSame(1, LibraryItem::count());
    }

    public function test_upload_stores_private_file_with_generated_name(): void
    {
        $this->upload($this->pdf('../../evil name.pdf'));
        $m = Media::firstOrFail();

        $this->assertMatchesRegularExpression('#^files/\d{4}/[0-9a-f-]{36}\.pdf$#', $m->path);
        Storage::disk('local')->assertExists($m->path);
        $this->assertSame('application/pdf', $m->mime);
        $this->assertSame(64, strlen($m->sha256));
        $this->assertStringNotContainsString('/', $m->original_name);
        $this->assertDatabaseHas('activity_logs', ['event' => 'library.uploaded']);
    }

    public function test_rejects_dangerous_or_disguised_files(): void
    {
        $bad = [
            UploadedFile::fake()->createWithContent('a.php', '<?php echo 1;'),
            UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            UploadedFile::fake()->createWithContent('a.html', '<script>alert(1)</script>'),
            UploadedFile::fake()->createWithContent('fake.pdf', '<?php system($_GET[0]);'),     // đuôi pdf, ruột là PHP
            UploadedFile::fake()->createWithContent('fake.png', '<html><script>alert(1)</script></html>'),
            UploadedFile::fake()->create('big.pdf', 21000, 'application/pdf'),
        ];
        foreach ($bad as $f) {
            $this->upload($f);
        }
        $this->assertSame(0, Media::count());
        $this->assertSame([], Storage::disk('local')->allFiles());

        $this->actingAs($this->admin)->post('/library', ['title' => 'x', 'kind' => 'other', 'visibility' => 'members'])->assertSessionHasErrors('file');
    }

    public function test_image_upload_and_inline_stream_has_safe_headers(): void
    {
        $this->upload($this->png());
        $it = LibraryItem::firstOrFail();
        $this->actingAs(User::factory()->create());

        $r = $this->get("/library/{$it->uuid}/file")->assertOk();
        $this->assertSame('image/png', $r->headers->get('content-type'));
        $this->assertSame('nosniff', $r->headers->get('x-content-type-options'));
        $this->assertStringContainsString('sandbox', $r->headers->get('content-security-policy'));
        $this->assertStringContainsString('inline', $r->headers->get('content-disposition'));
        $this->get("/library/{$it->uuid}")->assertSee('<img', false);
    }

    public function test_admin_only_items_are_hidden_from_members(): void
    {
        $it = $this->item(['title' => 'Bí mật', 'visibility' => 'admins']);
        $this->get('/library')->assertSee('Bí mật');

        $this->actingAs(User::factory()->create());
        $this->get('/library')->assertDontSee('Bí mật');
        $this->get("/library/{$it->uuid}")->assertNotFound();
        $this->get("/library/{$it->uuid}/file")->assertNotFound();
        $this->get("/library/{$it->uuid}/download")->assertNotFound();
    }

    public function test_download_respects_allow_download(): void
    {
        $it = $this->item(['allow_download' => 0]);
        $this->actingAs(User::factory()->create());
        $this->get("/library/{$it->uuid}/download")->assertForbidden();
        $this->get("/library/{$it->uuid}")->assertDontSee('Tải về');
        $this->get("/library/{$it->uuid}/file")->assertOk();

        $r = $this->actingAs($this->admin)->get("/library/{$it->uuid}/download")->assertOk();
        $this->assertStringContainsString('attachment', $r->headers->get('content-disposition'));
    }

    public function test_direct_file_path_is_not_reachable_and_ids_not_exposed(): void
    {
        $it = $this->item();
        $m = $it->media;
        $this->actingAs($this->admin);
        $this->assertContains($this->get('/storage/'.$m->path)->getStatusCode(), [403, 404]);
        $this->get("/library/{$it->id}")->assertNotFound();
    }

    public function test_edit_cannot_replace_file_and_delete_is_soft(): void
    {
        $it = $this->item();
        $this->actingAs($this->admin);
        $this->put("/library/{$it->uuid}", ['title' => 'Mới', 'kind' => 'stele', 'visibility' => 'members', 'file' => $this->pdf()])->assertSessionHasErrors('file');
        $this->put("/library/{$it->uuid}", ['title' => 'Tên mới', 'kind' => 'stele', 'visibility' => 'members', 'allow_download' => 1])->assertSessionHasNoErrors();
        $this->assertSame('Tên mới', $it->fresh()->title);
        $this->assertDatabaseHas('activity_logs', ['event' => 'library.updated']);

        $this->delete("/library/{$it->uuid}");
        $this->assertSoftDeleted('library_items', ['id' => $it->id]);
        Storage::disk('local')->assertExists($it->media->path);
        $this->get("/library/{$it->uuid}")->assertNotFound();
        $this->assertDatabaseHas('activity_logs', ['event' => 'library.deleted']);
    }

    public function test_title_xss_is_escaped_and_index_query_count_is_constant(): void
    {
        $this->upload($this->pdf(), ['title' => '<script>alert(1)</script>']);
        $this->get('/library')->assertDontSee('<script>alert(1)</script>', false);

        $this->get('/library');
        DB::enableQueryLog();
        $this->get('/library');
        $few = count(DB::getQueryLog());
        foreach (range(1, 6) as $i) {
            $this->upload($this->pdf("f{$i}.pdf"), ['title' => "Tư liệu {$i}"]);
        }
        DB::flushQueryLog();
        $this->get('/library');
        $this->assertSame($few, count(DB::getQueryLog()));
    }

    public function test_security_headers_present(): void
    {
        $r = $this->actingAs($this->admin)->get('/library');
        $this->assertSame('nosniff', $r->headers->get('x-content-type-options'));
        $this->assertSame('SAMEORIGIN', $r->headers->get('x-frame-options'));
        $this->assertNotNull($r->headers->get('permissions-policy'));
    }
}
