<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Services\TreeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TreeController extends Controller
{
    public function __construct(private TreeService $tree) {}

    public function index(Request $request)
    {
        Gate::authorize('member.view');

        $root = $request->filled('root')
            ? Member::query()->where('uuid', $request->string('root'))->firstOrFail()
            : $this->tree->defaultRoot();

        return view('tree.index', ['root' => $root]);
    }

    public function data(Request $request): JsonResponse
    {
        Gate::authorize('member.view');

        $request->validate([
            'root' => ['nullable', 'uuid'],
            'depth' => ['nullable', 'integer', 'between:0,'.TreeService::MAX_DEPTH],
        ]);

        $root = $request->filled('root')
            ? Member::query()->where('uuid', $request->string('root'))->firstOrFail()
            : $this->tree->defaultRoot();

        if (! $root) {
            return response()->json(['root' => null]);
        }

        return response()->json(['root' => $this->tree->descendants($root, (int) $request->input('depth', 3))]);
    }
}
