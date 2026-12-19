<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\FamilyChild;
use App\Models\Member;
use App\Models\User;
use App\Services\MemberImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlsDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class MemberImportTest extends TestCase
{
    use RefreshDatabase;

    private const HEAD = ['STT', 'Họ và tên', 'Giới tính', 'Đời', 'Ngày sinh', 'Ngày mất', 'Tình trạng', 'Con dâu/rể', 'Quê quán', 'STT cha', 'STT mẹ', 'Quan hệ với cha mẹ'];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function xlsx(array $rows, ?array $head = null, string $name = 'import.xlsx'): UploadedFile
    {
        $book = new Spreadsheet;
        $ws = $book->getActiveSheet();
        foreach (array_merge([$head ?? self::HEAD], $rows) as $r => $row) {
            foreach ($row as $c => $v) {
                $ws->setCellValueExplicit([$c + 1, $r + 1], (string) $v, 's');
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        (new Xlsx($book))->save($path);

        return new UploadedFile($path, $name, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    private function admin(): User
    {
        return $this->actingAs(User::factory()->admin()->create())->app->make('auth')->user();
    }

    private function preview(UploadedFile $file)
    {
        return $this->post('/members/import/preview', ['file' => $file]);
    }

    private function good(): array
    {
        return [
            [1, 'Nguyễn Văn Tổ', 'Nam', 1, '1900', '1990', '', '', 'Đà Nẵng', '', '', ''],
            [2, 'Trần Thị Cả', 'Nữ', 1, '1905', '1980', 'Đã mất', 'x', '', '', '', ''],
            [3, 'Nguyễn Văn Trưởng', 'Nam', 2, '15/03/1930', '', 'Còn sống', '', '', 1, 2, 'Con ruột'],
            [4, 'Nguyễn Văn Nuôi', 'Nam', 2, '1935', '', '', '', '', 1, 2, 'Con nuôi'],
        ];
    }

    public function test_only_admin_can_use_import(): void
    {
        $this->get('/members/import')->assertRedirect('/login');
        $this->post('/members/import/preview')->assertRedirect('/login');

        $this->actingAs(User::factory()->create());
        $this->get('/members/import')->assertForbidden();
        $this->get('/members/import/template')->assertForbidden();
        $this->preview($this->xlsx($this->good()))->assertForbidden();
        $this->post('/members/import', ['token' => str_repeat('a', 40)])->assertForbidden();
        $this->assertSame(0, Member::count());
    }

    public function test_template_download_is_a_valid_xlsx_that_imports_cleanly(): void
    {
        $this->admin();
        $res = $this->get('/members/import/template')->assertOk();
        $this->assertStringContainsString('spreadsheetml', $res->headers->get('content-type'));

        $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        file_put_contents($path, $res->streamedContent());
        $file = new UploadedFile($path, 'mau.xlsx', null, null, true);

        $this->preview($file)->assertOk()->assertSee('3 dòng')->assertSee('3 hợp lệ')->assertDontSee('lỗi');
    }

    public function test_preview_shows_rows_and_writes_nothing(): void
    {
        $this->admin();
        $this->preview($this->xlsx($this->good()))->assertOk()->assertSee('4 dòng')->assertSee('4 hợp lệ')->assertSee('Nhập 4 dòng hợp lệ');
        $this->assertSame(0, Member::count());
    }

    public function test_confirm_creates_members_and_parent_relations(): void
    {
        $admin = $this->admin();
        $this->preview($this->xlsx($this->good()));
        $token = session('import_token');

        $this->post('/members/import', ['token' => $token])->assertRedirect('/members')->assertSessionHas('status');

        $this->assertSame(4, Member::count());
        $to = Member::where('full_name', 'Nguyễn Văn Tổ')->firstOrFail();
        $this->assertSame('deceased', $to->status->value);      // suy ra từ ngày mất
        $this->assertSame('1990', $to->deathLabel());
        $this->assertSame('private', $to->privacy_level->value);
        $this->assertTrue(Member::where('full_name', 'Trần Thị Cả')->value('is_in_law') == 1);
        $this->assertSame('15/03/1930', Member::where('full_name', 'Nguyễn Văn Trưởng')->firstOrFail()->birthLabel());
        $this->assertSame(1, Family::count());                  // cùng cặp cha mẹ → một gia đình
        $this->assertSame(['adopted', 'biological'], FamilyChild::orderBy('relation')->get()->pluck('relation')->map->value->all());
        $this->assertDatabaseHas('activity_logs', ['event' => 'member.imported', 'user_id' => $admin->id]);
        Storage::disk('local')->assertDirectoryEmpty('imports');
    }

    public function test_errors_are_reported_per_row_and_bad_rows_are_skipped(): void
    {
        $this->admin();
        $rows = [
            [1, '', 'Nam', '', '', '', '', '', '', '', '', ''],                       // thiếu tên
            [2, 'Giới tính sai', 'Robot', '', '', '', '', '', '', '', '', ''],
            [3, 'Ngày sai', 'Nam', '', '31/02/1990', '', '', '', '', '', '', ''],
            [4, 'Mất trước sinh', 'Nam', '', '1950', '1940', '', '', '', '', '', ''],
            [5, 'Đời sai', 'Nam', 'abc', '', '', '', '', '', '', '', ''],
            [6, 'Cha không tồn tại', 'Nam', '', '', '', '', '', '', 99, '', ''],
            [7, 'Tự là cha', 'Nam', '', '', '', '', '', '', 7, '', ''],
            [7, 'Trùng STT', 'Nam', '', '', '', '', '', '', '', '', ''],
            [8, 'Tình trạng sai', 'Nam', '', '', '', 'Bay', '', '', '', '', ''],
            [9, 'Hợp lệ', 'Nữ', 3, '1990', '', '', '', '', '', '', ''],
        ];
        $res = $this->preview($this->xlsx($rows))->assertOk();
        $res->assertSee('Thiếu họ và tên')->assertSee('không hợp lệ (Nam/Nữ/Khác)')->assertSee('không tồn tại')->assertSee('Ngày mất trước ngày sinh')
            ->assertSee('Đời phải là số')->assertSee('không có trong file')->assertSee('trỏ về chính dòng này')->assertSee('bị trùng')->assertSee('Tình trạng')
            ->assertSee('1 hợp lệ');

        $this->post('/members/import', ['token' => session('import_token')])->assertSessionHas('status', fn ($s) => str_contains($s, 'Đã nhập 1 thành viên') && str_contains($s, 'bỏ qua 9'));
        $this->assertSame(['Hợp lệ'], Member::pluck('full_name')->all());
    }

    public function test_parent_cycle_in_file_is_an_error(): void
    {
        $this->admin();
        $rows = [
            [1, 'A', 'Nam', '', '', '', '', '', '', 2, '', ''],
            [2, 'B', 'Nam', '', '', '', '', '', '', 1, '', ''],
            [3, 'C', 'Nam', '', '', '', '', '', '', '', '', ''],
        ];
        $this->preview($this->xlsx($rows))->assertSee('tạo thành vòng')->assertSee('1 hợp lệ');
    }

    public function test_parent_in_an_invalid_row_does_not_break_import(): void
    {
        $this->admin();
        $rows = [
            [1, '', 'Nam', '', '', '', '', '', '', '', '', ''],
            [2, 'Con', 'Nam', '', '', '', '', '', '', 1, '', ''],
        ];
        $this->preview($this->xlsx($rows));
        $this->post('/members/import', ['token' => session('import_token')])->assertSessionHas('warnings', fn ($w) => str_contains($w[0], 'Dòng 3'));
        $this->assertSame(1, Member::count());
        $this->assertSame(0, FamilyChild::count());
    }

    public function test_excel_date_cells_and_decimal_numbers_are_understood(): void
    {
        $this->admin();
        $book = new Spreadsheet;
        $ws = $book->getActiveSheet();
        foreach (self::HEAD as $c => $h) {
            $ws->setCellValue([$c + 1, 1], $h);
        }
        $ws->setCellValue([2, 2], 'Ngày Excel');
        $ws->setCellValue([5, 2], XlsDate::PHPToExcel(gmmktime(0, 0, 0, 7, 4, 1985)));
        $ws->getStyle([5, 2])->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_DATE_DDMMYYYY);
        $ws->setCellValue([4, 2], 3.0);
        $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        (new Xlsx($book))->save($path);

        $this->preview(new UploadedFile($path, 'd.xlsx', null, null, true))->assertSee('1 hợp lệ');
        $this->post('/members/import', ['token' => session('import_token')]);
        $m = Member::firstOrFail();
        $this->assertSame('04/07/1985', $m->birthLabel());
        $this->assertSame(3, $m->generation);
    }

    public function test_flexible_headers_and_missing_name_column(): void
    {
        $this->admin();
        $this->preview($this->xlsx([['Nguyễn A', 'nam']], ['HỌ TÊN', 'giới tính']))->assertSee('1 hợp lệ');
        $this->preview($this->xlsx([['x']], ['Cái gì đó']))->assertSessionHasErrors('file');
    }

    public function test_rejects_non_xlsx_and_garbage_files(): void
    {
        $this->admin();
        $this->preview(UploadedFile::fake()->create('a.csv', 5, 'text/csv'))->assertSessionHasErrors('file');
        $this->preview(UploadedFile::fake()->create('a.xlsx', 5, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'))->assertSessionHasErrors('file');
        $this->post('/members/import/preview', [])->assertSessionHasErrors('file');
        $this->preview($this->xlsx([]))->assertSessionHasErrors('file');
        $this->assertSame(0, Member::count());
    }

    public function test_row_cap_is_enforced(): void
    {
        $this->admin();
        $rows = array_fill(0, MemberImportService::MAX_ROWS + 1, [null, 'Người']);
        $this->preview($this->xlsx($rows, ['STT', 'Họ và tên']))->assertSessionHasErrors('file');
    }

    public function test_token_must_belong_to_session_and_expire_cleanly(): void
    {
        $this->admin();
        $this->preview($this->xlsx($this->good()));
        $token = session('import_token');

        $this->post('/members/import', ['token' => str_repeat('b', 40)])->assertRedirect('/members/import')->assertSessionHasErrors('file');
        $this->post('/members/import', ['token' => '../../.env'])->assertSessionHasErrors('file');
        $this->post('/members/import', [])->assertSessionHasErrors('file');
        $this->assertSame(0, Member::count());

        $this->post('/members/import', ['token' => $token]);
        $this->post('/members/import', ['token' => $token])->assertSessionHasErrors('file'); // dùng lại
        $this->assertSame(4, Member::count());
    }

    public function test_another_admins_preview_token_cannot_be_used(): void
    {
        $a = User::factory()->admin()->create();
        $b = User::factory()->admin()->create();
        $this->actingAs($a);
        $this->preview($this->xlsx($this->good()));
        $token = session('import_token');
        $this->flushSession();

        $this->actingAs($b)->post('/members/import', ['token' => $token])->assertSessionHasErrors('file');
        $this->assertSame(0, Member::count());
    }

    public function test_possible_duplicates_are_warned_not_blocked(): void
    {
        $this->admin();
        Member::factory()->create(['full_name' => 'Nguyễn Văn Tổ', 'birth_date' => '1900-01-01', 'birth_precision' => 'year']);
        $this->preview($this->xlsx([[1, 'Nguyen Van To', 'Nam', 1, '1900']]))->assertSee('Có thể trùng')->assertSee('1 hợp lệ');
    }

    public function test_cell_content_is_escaped_in_preview(): void
    {
        $this->admin();
        $this->preview($this->xlsx([[1, '<script>alert(1)</script>', 'Nam']]))->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_import_into_existing_relations_respects_one_biological_family(): void
    {
        $this->admin();
        // hai dòng cùng là con ruột nhưng khác cặp cha mẹ không xung đột; một người chỉ khai một lần
        $rows = [
            [1, 'Cha', 'Nam'], [2, 'Mẹ', 'Nữ'],
            [3, 'Con', 'Nam', '', '', '', '', '', '', 1, 2],
        ];
        $this->preview($this->xlsx($rows));
        $this->post('/members/import', ['token' => session('import_token')])->assertSessionHasNoErrors();
        $this->assertSame(1, FamilyChild::count());
    }
}
