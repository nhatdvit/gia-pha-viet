<?php

namespace App\Http\Controllers;

use App\Http\Requests\FundCategoryRequest;
use App\Models\FundCategory;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FundCategoryController extends Controller
{
    public function index()
    {
        Gate::authorize('fund.manage');

        return view('fund.categories.index', [
            'categories' => FundCategory::query()->withCount('transactions')->orderBy('type', 'desc')->orderBy('name')->get(),
        ]);
    }

    public function store(FundCategoryRequest $request): RedirectResponse
    {
        $c = FundCategory::create(['type' => $request->validated('type'), 'name' => $request->validated('name'), 'is_active' => true]);
        ActivityLogger::log('fund.category_created', $c, [], ['type' => $c->type->value, 'name' => $c->name], $request->user()->id);

        return back()->with('status', 'Đã thêm danh mục.');
    }

    public function update(FundCategoryRequest $request, FundCategory $category): RedirectResponse
    {
        $category->name = $request->validated('name');
        $category->is_active = $request->boolean('is_active');
        $changes = $category->getDirty();
        if ($changes) {
            $old = array_intersect_key($category->getOriginal(), $changes);
            $category->save();
            ActivityLogger::log('fund.category_updated', $category, $old, $changes, $request->user()->id);
        }

        return back()->with('status', 'Đã lưu danh mục.');
    }

    /** Chỉ xóa được danh mục chưa có giao dịch nào; đã dùng thì chỉ ẩn. */
    public function destroy(Request $request, FundCategory $category): RedirectResponse
    {
        Gate::authorize('fund.manage');
        if ($category->transactions()->exists()) {
            return back()->withErrors(['category' => 'Danh mục đã có giao dịch, chỉ có thể ẩn.']);
        }
        $category->delete();
        ActivityLogger::log('fund.category_deleted', $category, ['type' => $category->type->value, 'name' => $category->name], [], $request->user()->id);

        return back()->with('status', 'Đã xóa danh mục.');
    }
}
