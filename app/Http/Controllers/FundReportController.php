<?php

namespace App\Http\Controllers;

use App\Services\FundLedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FundReportController extends Controller
{
    public function __construct(private FundLedgerService $ledger) {}

    public function index(Request $request)
    {
        Gate::authorize('fund.view');
        [$from, $to] = $this->range($request);

        return view('fund.reports', ['from' => $from, 'to' => $to, 'report' => $this->ledger->report($from, $to), 'admin' => $request->user()->can('fund.manage')]);
    }

    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('fund.manage');
        [$from, $to] = $this->range($request);
        $report = $this->ledger->report($from, $to);
        $rows = $this->ledger->confirmed()->with('category')->whereBetween('occurred_on', [$from, $to])->orderBy('occurred_on')->orderBy('id')->get();

        $book = new Spreadsheet;
        $ws = $book->getActiveSheet()->setTitle('Sổ quỹ');
        $r = 1;
        foreach ([['Báo cáo quỹ họ', ''], ['Từ ngày', $from], ['Đến ngày', $to], ['Số dư đầu kỳ', $report['opening']], ['Tổng thu', $report['income']], ['Tổng chi', $report['expense']], ['Số dư cuối kỳ', $report['closing']]] as [$a, $b]) {
            $this->put($ws, 1, $r, $a);
            $this->put($ws, 2, $r++, $b);
        }
        $r++;
        foreach (['Số phiếu', 'Ngày', 'Loại', 'Danh mục', 'Số tiền (VND)', 'Nội dung', 'Người nộp/nhận'] as $c => $h) {
            $this->put($ws, $c + 1, $r, $h);
        }
        $ws->getStyle("A{$r}:G{$r}")->getFont()->setBold(true);
        foreach ($rows as $t) {
            $r++;
            foreach ([$t->code, $t->occurred_on->format('d/m/Y'), $t->type->label(), $t->category->name, $t->amount, $t->description, $t->counterparty_name] as $c => $v) {
                $this->put($ws, $c + 1, $r, $v);
            }
        }
        foreach (range('A', 'G') as $col) {
            $ws->getColumnDimension($col)->setWidth($col === 'F' ? 40 : 18);
        }

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
        }, "bao-cao-quy-{$from}-{$to}.xlsx", ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** Ô văn bản luôn là chuỗi; chuỗi bắt đầu bằng = + - @ bị vô hiệu hóa để không thành công thức. */
    private function put($ws, int $col, int $row, mixed $value): void
    {
        if (is_int($value)) {
            $ws->setCellValue([$col, $row], $value);

            return;
        }
        $s = (string) $value;
        if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            $s = "'".$s;
        }
        $ws->setCellValueExplicit([$col, $row], $s, DataType::TYPE_STRING);
    }

    private function range(Request $request): array
    {
        $v = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from']]);

        return [$v['from'] ?? now()->startOfYear()->toDateString(), $v['to'] ?? now()->toDateString()];
    }
}
