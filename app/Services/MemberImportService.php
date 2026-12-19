<?php

namespace App\Services;

use App\Enums\ChildRelation;
use App\Enums\Gender;
use App\Models\Member;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\PartialDate;
use App\Support\VietnameseText;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlsDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

/**
 * Import thành viên từ Excel: đọc → kiểm tra từng dòng → xem trước → xác nhận mới ghi.
 * Cột STT / STT cha / STT mẹ cho phép dựng luôn quan hệ cha mẹ - con trong cùng file.
 */
class MemberImportService
{
    public const MAX_ROWS = 3000;

    public const MAX_BYTES = 5 * 1024 * 1024;

    /** khóa → [tiêu đề chuẩn hiển thị, các tên cột chấp nhận (đã bỏ dấu, chữ thường)] */
    private const COLUMNS = [
        'ref' => ['STT', ['stt', 'ma', 'id']],
        'full_name' => ['Họ và tên', ['ho va ten', 'ho ten', 'ten']],
        'gender' => ['Giới tính', ['gioi tinh']],
        'generation' => ['Đời', ['doi', 'the he']],
        'birth' => ['Ngày sinh', ['ngay sinh', 'nam sinh', 'sinh']],
        'death' => ['Ngày mất', ['ngay mat', 'nam mat', 'mat']],
        'status' => ['Tình trạng', ['tinh trang']],
        'in_law' => ['Con dâu/rể', ['con dau/re', 'con dau re', 'dau re']],
        'hometown' => ['Quê quán', ['que quan', 'que']],
        'father' => ['STT cha', ['stt cha', 'cha']],
        'mother' => ['STT mẹ', ['stt me', 'me']],
        'relation' => ['Quan hệ với cha mẹ', ['quan he voi cha me', 'quan he']],
    ];

    public function __construct(private MemberService $members, private GenealogyService $genealogy) {}

    // ------------------------------------------------------------------ Mẫu

    public function templateXlsx(): string
    {
        $sheet = new Spreadsheet;
        $ws = $sheet->getActiveSheet()->setTitle('Thành viên');
        $col = 1;
        foreach (self::COLUMNS as [$title]) {
            $ws->setCellValue([$col, 1], $title);
            $ws->getColumnDimensionByColumn($col)->setWidth(max(12, mb_strlen($title) + 4));
            $col++;
        }
        $ws->getStyle('A1:L1')->getFont()->setBold(true);
        $example = [
            [1, 'Nguyễn Văn Tổ', 'Nam', 1, '1900', '1990', 'Đã mất', '', 'Đà Nẵng', '', '', ''],
            [2, 'Trần Thị Cả', 'Nữ', 1, '1905', '1980', 'Đã mất', 'x', '', '', '', ''],
            [3, 'Nguyễn Văn Trưởng', 'Nam', 2, '15/03/1930', '', 'Còn sống', '', 'Đà Nẵng', 1, 2, 'Con ruột'],
        ];
        foreach ($example as $r => $row) {
            foreach ($row as $c => $value) {
                $ws->setCellValueExplicit([$c + 1, $r + 2], (string) $value, DataType::TYPE_STRING);
            }
        }

        $help = $sheet->createSheet()->setTitle('Hướng dẫn');
        $lines = [
            'Mỗi dòng là một người. Bắt buộc: Họ và tên.',
            'Giới tính: Nam / Nữ / Khác. Tình trạng: Còn sống / Đã mất (để trống: có ngày mất thì Đã mất, ngược lại Còn sống).',
            'Ngày sinh/mất: dd/mm/yyyy, mm/yyyy hoặc chỉ yyyy (nhập thành văn bản hoặc ô ngày của Excel).',
            'Con dâu/rể: nhập x (hoặc có/1) nếu là người về làm dâu/rể.',
            'STT là số thứ tự tự đặt trong file. "STT cha" / "STT mẹ" trỏ tới STT của cha/mẹ trong cùng file để tự tạo quan hệ.',
            'Quan hệ với cha mẹ: Con ruột (mặc định) hoặc Con nuôi.',
            'Tối đa '.self::MAX_ROWS.' dòng/lần. Hệ thống xem trước và báo lỗi từng dòng; chỉ dòng hợp lệ được nhập sau khi bạn xác nhận.',
        ];
        foreach ($lines as $i => $line) {
            $help->setCellValue([1, $i + 1], $line);
        }
        $help->getColumnDimension('A')->setWidth(120);

        $path = tempnam(sys_get_temp_dir(), 'tpl');
        (new Xlsx($sheet))->save($path);
        $bytes = (string) file_get_contents($path);
        @unlink($path);

        return $bytes;
    }

    // ------------------------------------------------------------------ Đọc + kiểm tra

    /**
     * @return array{rows: list<array<string,mixed>>, summary: array<string,int>, fatal: ?string}
     */
    public function parse(string $path): array
    {
        try {
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadEmptyCells(false);
            $ws = $reader->load($path)->getSheet(0);
        } catch (Throwable) {
            return ['rows' => [], 'summary' => [], 'fatal' => 'Không đọc được file. Hãy dùng file .xlsx đúng mẫu.'];
        }

        $highestCol = Coordinate::columnIndexFromString($ws->getHighestDataColumn());
        $highestRow = $ws->getHighestDataRow();

        $map = [];
        for ($c = 1; $c <= $highestCol; $c++) {
            $head = VietnameseText::normalize((string) $ws->getCell([$c, 1])->getValue());
            foreach (self::COLUMNS as $key => [, $names]) {
                if (! isset($map[$key]) && in_array($head, $names, true)) {
                    $map[$key] = $c;
                }
            }
        }
        if (! isset($map['full_name'])) {
            return ['rows' => [], 'summary' => [], 'fatal' => 'Thiếu cột "Họ và tên" ở dòng đầu tiên. Hãy tải file mẫu.'];
        }
        if ($highestRow - 1 > self::MAX_ROWS) {
            return ['rows' => [], 'summary' => [], 'fatal' => 'File có hơn '.self::MAX_ROWS.' dòng. Hãy chia nhỏ file.'];
        }

        $rows = [];
        for ($r = 2; $r <= $highestRow; $r++) {
            $raw = [];
            foreach ($map as $key => $c) {
                $raw[$key] = $this->cell($ws->getCell([$c, $r]));
            }
            if (collect($raw)->every(fn ($v) => $v === null || $v === '')) {
                continue;
            }
            $rows[] = $this->validateRow($r, $raw);
        }

        $this->validateReferences($rows);
        $this->flagDuplicates($rows);

        $ok = collect($rows)->where('errors', [])->count();

        return [
            'rows' => $rows,
            'summary' => ['total' => count($rows), 'ok' => $ok, 'error' => count($rows) - $ok, 'warning' => collect($rows)->filter(fn ($x) => $x['errors'] === [] && $x['warnings'] !== [])->count()],
            'fatal' => count($rows) === 0 ? 'File không có dòng dữ liệu nào.' : null,
        ];
    }

    private function cell(Cell $cell): ?string
    {
        $value = $cell->getValue();
        if ($value === null) {
            return null;
        }
        if (is_numeric($value) && XlsDate::isDateTime($cell)) {
            // Ô ngày của Excel → dd/mm/yyyy
            return XlsDate::excelToDateTimeObject((float) $value)->format('d/m/Y');
        }
        if (is_float($value) && floor($value) === $value) {
            $value = (int) $value;
        }

        return trim((string) $value);
    }

    /** @param  array<string, ?string>  $raw */
    private function validateRow(int $line, array $raw): array
    {
        $errors = [];
        $warnings = [];
        $v = fn ($k) => ($raw[$k] ?? '') === '' ? null : $raw[$k];

        $name = $v('full_name');
        if (! $name) {
            $errors[] = 'Thiếu họ và tên.';
        } elseif (mb_strlen($name) > 120) {
            $errors[] = 'Họ và tên dài quá 120 ký tự.';
        }

        $gender = Gender::Unknown;
        if ($g = $v('gender')) {
            $gender = match (VietnameseText::normalize($g)) {
                'nam', 'male', 'm' => Gender::Male,
                'nu', 'female', 'f' => Gender::Female,
                'khac', 'other' => Gender::Other,
                default => null,
            };
            if (! $gender) {
                $errors[] = "Giới tính \"{$g}\" không hợp lệ (Nam/Nữ/Khác).";
                $gender = Gender::Unknown;
            }
        }

        $generation = null;
        if (($g = $v('generation')) !== null) {
            if (! ctype_digit($g) || (int) $g < 1 || (int) $g > 99) {
                $errors[] = 'Đời phải là số từ 1 đến 99.';
            } else {
                $generation = (int) $g;
            }
        }

        $birth = $this->date($v('birth'), 'sinh', $errors);
        $death = $this->date($v('death'), 'mất', $errors);
        if ($birth && $death && PartialDate::compare($death, $birth) < 0) {
            $errors[] = 'Ngày mất trước ngày sinh.';
        }

        $statusText = $v('status') ? VietnameseText::normalize($v('status')) : null;
        $status = match (true) {
            $statusText === null => $death ? 'deceased' : 'living',
            in_array($statusText, ['con song', 'song'], true) => 'living',
            in_array($statusText, ['da mat', 'mat'], true) => 'deceased',
            in_array($statusText, ['khong ro', 'chua ro'], true) => 'unknown',
            default => null,
        };
        if ($status === null) {
            $errors[] = "Tình trạng \"{$v('status')}\" không hợp lệ (Còn sống/Đã mất).";
            $status = 'living';
        }
        if ($status !== 'deceased' && $death) {
            $warnings[] = 'Có ngày mất nhưng tình trạng không phải Đã mất: bỏ qua ngày mất.';
            $death = null;
        }

        $relation = ChildRelation::Biological;
        if ($rel = $v('relation')) {
            $relation = match (VietnameseText::normalize($rel)) {
                'con ruot', 'ruot' => ChildRelation::Biological,
                'con nuoi', 'nuoi' => ChildRelation::Adopted,
                default => null,
            };
            if (! $relation) {
                $errors[] = "Quan hệ \"{$rel}\" không hợp lệ (Con ruột/Con nuôi).";
                $relation = ChildRelation::Biological;
            }
        }

        $inLaw = $v('in_law') !== null && in_array(VietnameseText::normalize($v('in_law')), ['x', 'co', '1', 'true', 'yes'], true);

        return [
            'line' => $line,
            'ref' => $v('ref'),
            'father' => $v('father'),
            'mother' => $v('mother'),
            'relation' => $relation->value,
            'errors' => $errors,
            'warnings' => $warnings,
            'data' => [
                'full_name' => $name,
                'gender' => $gender->value,
                'generation' => $generation,
                'status' => $status,
                'is_in_law' => $inLaw,
                'hometown' => $v('hometown') ? mb_substr($v('hometown'), 0, 160) : null,
                'privacy_level' => 'private',
                'birth_day' => $birth[0] ?? null, 'birth_month' => $birth[1] ?? null, 'birth_year' => $birth[2] ?? null,
                'death_day' => $death[0] ?? null, 'death_month' => $death[1] ?? null, 'death_year' => $death[2] ?? null,
            ],
        ];
    }

    /** @return ?array{0: ?int, 1: ?int, 2: ?int} [ngày, tháng, năm] */
    private function date(?string $text, string $label, array &$errors): ?array
    {
        if ($text === null) {
            return null;
        }
        if (preg_match('#^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$#', $text, $m)) {
            $parts = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('#^(\d{1,2})[/.-](\d{4})$#', $text, $m)) {
            $parts = [null, (int) $m[1], (int) $m[2]];
        } elseif (preg_match('#^\d{4}$#', $text)) {
            $parts = [null, null, (int) $text];
        } else {
            $errors[] = "Ngày {$label} \"{$text}\" không đúng định dạng (dd/mm/yyyy, mm/yyyy hoặc yyyy).";

            return null;
        }
        if ($error = PartialDate::validate(...$parts)) {
            $errors[] = "Ngày {$label}: {$error}";

            return null;
        }

        return $parts;
    }

    /** STT duy nhất, tham chiếu cha/mẹ tồn tại, không tự tham chiếu, không vòng. */
    private function validateReferences(array &$rows): void
    {
        $byRef = [];
        foreach ($rows as $i => $row) {
            if ($row['ref'] === null) {
                continue;
            }
            if (isset($byRef[$row['ref']])) {
                $rows[$i]['errors'][] = "STT {$row['ref']} bị trùng với dòng {$rows[$byRef[$row['ref']]]['line']}.";
            } else {
                $byRef[$row['ref']] = $i;
            }
        }

        foreach ($rows as $i => &$row) {
            foreach (['father' => 'cha', 'mother' => 'mẹ'] as $key => $label) {
                $target = $row[$key];
                if ($target === null) {
                    continue;
                }
                if ($row['ref'] === null) {
                    $row['errors'][] = "Có STT {$label} nhưng dòng này chưa có STT.";
                } elseif (! isset($byRef[$target])) {
                    $row['errors'][] = "STT {$label} \"{$target}\" không có trong file.";
                } elseif ($target === $row['ref']) {
                    $row['errors'][] = "STT {$label} trỏ về chính dòng này.";
                }
            }
            if ($row['father'] !== null && $row['father'] === $row['mother']) {
                $row['errors'][] = 'STT cha và STT mẹ trùng nhau.';
            }
        }
        unset($row);

        // Vòng cha mẹ - con trong file.
        foreach ($rows as $i => $row) {
            $seen = [];
            $stack = [$row['ref']];
            while ($stack && $row['ref'] !== null) {
                $ref = array_pop($stack);
                $j = $byRef[$ref] ?? null;
                if ($j === null) {
                    continue;
                }
                foreach ([$rows[$j]['father'], $rows[$j]['mother']] as $parent) {
                    if ($parent === null) {
                        continue;
                    }
                    if ($parent === $row['ref']) {
                        $rows[$i]['errors'][] = 'Quan hệ cha mẹ - con tạo thành vòng.';
                        break 2;
                    }
                    if (! isset($seen[$parent])) {
                        $seen[$parent] = true;
                        $stack[] = $parent;
                    }
                }
            }
        }
    }

    /** Cảnh báo (không chặn) nếu đã có người trùng tên + năm sinh trong hệ thống. */
    private function flagDuplicates(array &$rows): void
    {
        $names = collect($rows)->pluck('data.full_name')->filter()->map(fn ($n) => VietnameseText::normalize($n))->unique()->values();
        if ($names->isEmpty()) {
            return;
        }
        $existing = Member::query()->whereIn('search_name', $names)->get(['search_name', 'birth_date'])
            ->groupBy('search_name')->map(fn ($g) => $g->map(fn ($m) => $m->birth_date?->year)->all());

        foreach ($rows as &$row) {
            $n = VietnameseText::normalize((string) $row['data']['full_name']);
            if (! isset($existing[$n])) {
                continue;
            }
            $year = $row['data']['birth_year'];
            if (in_array($year, $existing[$n], true) || ! $year) {
                $row['warnings'][] = 'Có thể trùng với một thành viên đã có (cùng tên'.($year ? ' và năm sinh' : '').').';
            }
        }
    }

    // ------------------------------------------------------------------ Lưu tạm bản xem trước

    public function stash(array $parsed): string
    {
        $token = Str::random(40);
        Storage::disk('local')->put("imports/{$token}.json", json_encode($parsed, JSON_UNESCAPED_UNICODE));

        return $token;
    }

    public function unstash(string $token): ?array
    {
        if (! preg_match('/^[A-Za-z0-9]{40}$/', $token) || ! Storage::disk('local')->exists("imports/{$token}.json")) {
            return null;
        }

        return json_decode(Storage::disk('local')->get("imports/{$token}.json"), true);
    }

    public function forget(string $token): void
    {
        if (preg_match('/^[A-Za-z0-9]{40}$/', $token)) {
            Storage::disk('local')->delete("imports/{$token}.json");
        }
    }

    // ------------------------------------------------------------------ Ghi

    /**
     * Nhập các dòng hợp lệ. Quan hệ lỗi (vòng, trùng cha mẹ ruột…) bị bỏ qua và báo lại, không hủy cả lô.
     *
     * @return array{created: int, skipped: int, relations: int, relation_errors: list<string>}
     */
    public function import(User $actor, array $parsed): array
    {
        $rows = $parsed['rows'];
        $valid = array_values(array_filter($rows, fn ($r) => $r['errors'] === []));
        if (! $valid) {
            throw ValidationException::withMessages(['file' => 'Không có dòng hợp lệ để nhập.']);
        }

        return DB::transaction(function () use ($actor, $rows, $valid) {
            $byRef = [];
            $created = [];
            foreach ($valid as $row) {
                $member = $this->members->create($actor, $row['data']);
                $created[$row['line']] = $member;
                if ($row['ref'] !== null) {
                    $byRef[$row['ref']] = $member;
                }
            }

            $relations = 0;
            $problems = [];
            foreach ($valid as $row) {
                if ($row['father'] === null && $row['mother'] === null) {
                    continue;
                }
                $father = $row['father'] !== null ? ($byRef[$row['father']] ?? null) : null;
                $mother = $row['mother'] !== null ? ($byRef[$row['mother']] ?? null) : null;
                if (! $father && ! $mother) {
                    $problems[] = "Dòng {$row['line']}: cha/mẹ nằm ở dòng lỗi nên chưa nối quan hệ.";

                    continue;
                }
                try {
                    $this->genealogy->addParents($actor, $created[$row['line']], $father, $mother, ChildRelation::from($row['relation']));
                    $relations++;
                } catch (ValidationException $e) {
                    $problems[] = "Dòng {$row['line']}: ".collect($e->errors())->flatten()->first();
                }
            }

            ActivityLogger::log('member.imported', null, [], ['so_nguoi' => count($created), 'so_quan_he' => $relations, 'dong_loi_bo_qua' => count($rows) - count($valid)], $actor->id);

            return [
                'created' => count($created),
                'skipped' => count($rows) - count($valid),
                'relations' => $relations,
                'relation_errors' => $problems,
            ];
        });
    }
}
