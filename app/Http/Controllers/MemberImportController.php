<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportPreviewRequest;
use App\Services\MemberImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MemberImportController extends Controller
{
    public function __construct(private MemberImportService $import) {}

    public function create()
    {
        Gate::authorize('member.manage');

        return view('members.import');
    }

    public function template(): StreamedResponse
    {
        Gate::authorize('member.manage');

        return response()->streamDownload(
            fn () => print $this->import->templateXlsx(),
            'mau-nhap-thanh-vien.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    public function preview(ImportPreviewRequest $request)
    {
        $parsed = $this->import->parse($request->file('file')->getRealPath());

        if ($parsed['fatal']) {
            throw ValidationException::withMessages(['file' => $parsed['fatal']]);
        }

        if ($old = session('import_token')) {
            $this->import->forget($old);
        }
        $token = $this->import->stash($parsed);
        session(['import_token' => $token]);

        return view('members.import', ['parsed' => $parsed, 'token' => $token]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('member.manage');

        $token = (string) $request->input('token');
        if (! hash_equals((string) session('import_token'), $token) || ! ($parsed = $this->import->unstash($token))) {
            return redirect()->route('members.import')->withErrors(['file' => 'Bản xem trước đã hết hạn. Hãy tải file lên lại.']);
        }

        set_time_limit(300);
        $result = $this->import->import($request->user(), $parsed);
        $this->import->forget($token);
        session()->forget('import_token');

        return redirect()->route('members.index')
            ->with('status', "Đã nhập {$result['created']} thành viên, {$result['relations']} quan hệ cha mẹ".($result['skipped'] ? ", bỏ qua {$result['skipped']} dòng lỗi" : '').'.')
            ->with('warnings', $result['relation_errors']);
    }
}
