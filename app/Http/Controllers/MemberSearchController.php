<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Support\VietnameseText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MemberSearchController extends Controller
{
    /** Gợi ý chọn người (cho form quan hệ). Chỉ trả trường công khai: tên, đời, năm sinh. */
    public function __invoke(Request $request): JsonResponse
    {
        Gate::authorize($request->routeIs('tree.search') ? 'member.view' : 'member.manage');

        $q = VietnameseText::normalize($request->string('q')->toString());
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $exclude = $request->string('exclude')->toString();

        $members = Member::query()
            ->select(['uuid', 'full_name', 'display_name', 'generation', 'birth_date', 'birth_precision', 'gender'])
            ->where(function ($query) use ($q) {
                foreach (explode(' ', $q) as $word) {
                    $query->where('search_name', 'like', '%'.VietnameseText::escapeLike($word).'%');
                }
            })
            ->when($exclude !== '', fn ($query) => $query->where('uuid', '!=', $exclude))
            ->orderBy('full_name')
            ->limit(10)
            ->get()
            ->map(fn (Member $m) => [
                'uuid' => $m->uuid,
                'name' => $m->full_name,
                'generation' => $m->generation,
                'birth' => $m->birthLabel(false),
                'gender' => $m->gender->label(),
            ]);

        return response()->json($members);
    }
}
