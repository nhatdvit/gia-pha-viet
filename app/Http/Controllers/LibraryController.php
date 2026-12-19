<?php

namespace App\Http\Controllers;

use App\Http\Requests\LibraryItemRequest;
use App\Models\LibraryItem;
use App\Services\MediaService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LibraryController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('library.view');
        $f = $request->validate(['kind' => ['nullable', 'string', 'in:'.implode(',', array_keys(LibraryItem::KINDS))], 'q' => ['nullable', 'string', 'max:100']]);

        $items = LibraryItem::query()->with('media:id,mime,size')
            ->when(! $request->user()->can('library.manage'), fn ($q) => $q->where('visibility', 'members'))
            ->when($f['kind'] ?? null, fn ($q, $v) => $q->where('kind', $v))
            ->when($f['q'] ?? null, fn ($q, $v) => $q->where('title', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $v).'%'))
            ->latest()->paginate(18)->withQueryString();

        return view('library.index', ['items' => $items, 'filters' => ['kind' => $f['kind'] ?? null, 'q' => $f['q'] ?? null], 'admin' => $request->user()->can('library.manage')]);
    }

    public function create()
    {
        Gate::authorize('library.manage');

        return view('library.form', ['item' => new LibraryItem(['kind' => 'other', 'visibility' => 'members', 'allow_download' => true])]);
    }

    public function store(LibraryItemRequest $request, MediaService $media): RedirectResponse
    {
        $m = $media->store($request->file('file'), $request->user());
        $item = LibraryItem::create($request->payload() + ['media_id' => $m->id, 'created_by' => $request->user()->id]);
        ActivityLogger::log('library.uploaded', $item, [], ['title' => $item->title, 'file' => $m->original_name, 'sha256' => $m->sha256], $request->user()->id);

        return redirect()->route('library.show', $item)->with('status', 'Đã tải lên tư liệu.');
    }

    public function show(Request $request, LibraryItem $item)
    {
        $this->authorizeView($request, $item);

        return view('library.show', ['item' => $item->load('media', 'creator:id,name'), 'admin' => $request->user()->can('library.manage'), 'canDownload' => $this->canDownload($request, $item)]);
    }

    public function edit(LibraryItem $item)
    {
        Gate::authorize('library.manage');

        return view('library.form', ['item' => $item]);
    }

    public function update(LibraryItemRequest $request, LibraryItem $item): RedirectResponse
    {
        $item->fill($request->payload());
        $changes = $item->getDirty();
        if ($changes) {
            $old = array_intersect_key($item->getOriginal(), $changes);
            $item->save();
            ActivityLogger::log('library.updated', $item, $old, $changes, $request->user()->id);
        }

        return redirect()->route('library.show', $item)->with('status', 'Đã lưu.');
    }

    /** Xóa mềm; tệp vẫn giữ trên disk để khôi phục/sao lưu. */
    public function destroy(Request $request, LibraryItem $item): RedirectResponse
    {
        Gate::authorize('library.manage');
        $item->delete();
        ActivityLogger::log('library.deleted', $item, ['title' => $item->title], [], $request->user()->id);

        return redirect()->route('library.index')->with('status', 'Đã xóa tư liệu.');
    }

    /** Xem trực tiếp (ảnh/PDF) – chỉ qua controller có kiểm quyền. */
    public function file(Request $request, LibraryItem $item): StreamedResponse
    {
        $this->authorizeView($request, $item);

        return $this->stream($item, 'inline');
    }

    public function download(Request $request, LibraryItem $item): StreamedResponse
    {
        $this->authorizeView($request, $item);
        abort_unless($this->canDownload($request, $item), 403);

        return $this->stream($item, 'attachment');
    }

    private function authorizeView(Request $request, LibraryItem $item): void
    {
        Gate::authorize('library.view');
        abort_if($item->visibility === 'admins' && ! $request->user()->can('library.manage'), 404);
    }

    private function canDownload(Request $request, LibraryItem $item): bool
    {
        return $item->allow_download || $request->user()->can('library.manage');
    }

    private function stream(LibraryItem $item, string $disposition): StreamedResponse
    {
        $m = $item->media;
        abort_unless(Storage::disk('local')->exists($m->path), 404);
        $name = preg_replace('/[^\pL\pN\s._()-]/u', '_', $m->original_name);

        return Storage::disk('local')->response($m->path, $name, [
            'Content-Type' => $m->mime, 'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
            'Cache-Control' => 'private, max-age=300',
        ], $disposition);
    }
}
