<?php

namespace App\Http\Controllers;

use App\Http\Requests\PostRequest;
use App\Models\Post;
use App\Notifications\AppNotice;
use App\Services\Notifier;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PostController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('post.view');
        $admin = $request->user()->can('post.manage');
        $uid = $request->user()->id;

        $posts = Post::query()->with('author:id,name')
            ->addSelect(['is_read' => DB::table('post_reads')->selectRaw('1')->whereColumn('post_id', 'posts.id')->where('user_id', $uid)->limit(1)])
            ->when(! $admin, fn ($q) => $q->published())
            ->orderByDesc('is_announcement')->orderByDesc(DB::raw('COALESCE(published_at, created_at)'))
            ->paginate(15)->withQueryString();

        return view('posts.index', ['posts' => $posts, 'admin' => $admin]);
    }

    public function create()
    {
        Gate::authorize('post.manage');

        return view('posts.form', ['post' => new Post]);
    }

    public function store(PostRequest $request): RedirectResponse
    {
        $post = new Post($request->payload());
        $post->status = 'draft';
        $post->created_by = $request->user()->id;
        $post->save();
        ActivityLogger::log('post.created', $post, [], ['title' => $post->title], $request->user()->id);

        return redirect()->route('posts.show', $post)->with('status', 'Đã lưu bản nháp. Bấm "Đăng" để thành viên thấy.');
    }

    public function show(Request $request, Post $post)
    {
        Gate::authorize('post.view');
        $admin = $request->user()->can('post.manage');
        abort_if(! $admin && ! ($post->isPublished() && $post->published_at <= now()), 404);

        if ($post->isPublished()) {
            DB::table('post_reads')->insertOrIgnore(['post_id' => $post->id, 'user_id' => $request->user()->id, 'read_at' => now()]);
        }
        $readers = $admin ? DB::table('post_reads')->where('post_id', $post->id)->count() : null;

        return view('posts.show', ['post' => $post->load('author:id,name'), 'admin' => $admin, 'readers' => $readers]);
    }

    public function edit(Post $post)
    {
        Gate::authorize('post.manage');

        return view('posts.form', ['post' => $post]);
    }

    public function update(PostRequest $request, Post $post): RedirectResponse
    {
        $post->fill($request->payload());
        $changes = $post->getDirty();
        if ($changes) {
            $post->save();
            ActivityLogger::log('post.updated', $post, [], array_keys($changes), $request->user()->id);
        }

        return redirect()->route('posts.show', $post)->with('status', 'Đã lưu.');
    }

    public function destroy(Request $request, Post $post): RedirectResponse
    {
        Gate::authorize('post.manage');
        $post->delete();
        ActivityLogger::log('post.deleted', $post, ['title' => $post->title], [], $request->user()->id);

        return redirect()->route('posts.index')->with('status', 'Đã xóa bài viết.');
    }

    public function publish(Request $request, Post $post): RedirectResponse
    {
        Gate::authorize('post.manage');
        if (! $post->isPublished()) {
            $post->status = 'published';
            $post->published_at = now();
            $post->save();
            ActivityLogger::log('post.published', $post, ['status' => 'draft'], ['status' => 'published'], $request->user()->id);
            app(Notifier::class)->broadcast(new AppNotice(
                kind: $post->is_announcement ? 'announcement' : 'post',
                title: ($post->is_announcement ? 'Thông báo: ' : 'Bài mới: ').$post->title,
                body: $post->excerpt(),
                url: route('posts.show', $post, false),
                icon: $post->is_announcement ? 'bi-megaphone' : 'bi-newspaper',
            ), $request->user());
        }

        return back()->with('status', 'Đã đăng bài.');
    }

    public function unpublish(Request $request, Post $post): RedirectResponse
    {
        Gate::authorize('post.manage');
        if ($post->isPublished()) {
            $post->status = 'draft';
            $post->save();
            ActivityLogger::log('post.unpublished', $post, ['status' => 'published'], ['status' => 'draft'], $request->user()->id);
        }

        return back()->with('status', 'Đã gỡ bài về bản nháp.');
    }

    public function readAll(Request $request): RedirectResponse
    {
        Gate::authorize('post.view');
        $ids = Post::published()->pluck('id');
        DB::table('post_reads')->insertOrIgnore($ids->map(fn ($id) => ['post_id' => $id, 'user_id' => $request->user()->id, 'read_at' => now()])->all());

        return back()->with('status', 'Đã đánh dấu đã đọc tất cả.');
    }
}
