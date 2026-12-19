<?php

namespace App\Http\Controllers;

use App\Enums\ChildRelation;
use App\Http\Requests\AddChildRequest;
use App\Http\Requests\AddParentsRequest;
use App\Http\Requests\AddSpouseRequest;
use App\Http\Requests\UpdateFamilyRequest;
use App\Models\Family;
use App\Models\Member;
use App\Services\GenealogyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MemberRelationController extends Controller
{
    public function __construct(private GenealogyService $genealogy) {}

    public function addSpouse(AddSpouseRequest $request, Member $member): RedirectResponse
    {
        $result = $this->genealogy->addSpouse(
            $request->user(), $member, $request->validated('role'), $request->validated('mode'),
            $request->spouse(), $request->newData(), $request->familyData(),
        );

        return $this->done('Đã thêm vợ/chồng.', $result['warnings']);
    }

    public function addParents(AddParentsRequest $request, Member $member): RedirectResponse
    {
        $result = $this->genealogy->addParents(
            $request->user(), $member, $request->father(), $request->mother(), ChildRelation::from($request->validated('relation')),
        );

        return $this->done('Đã thêm cha mẹ.', $result['warnings']);
    }

    public function addChild(AddChildRequest $request, Family $family): RedirectResponse
    {
        $result = $this->genealogy->addChild(
            $request->user(), $family, $request->validated('mode'), $request->child(), $request->newData(),
            ChildRelation::from($request->validated('relation')), $request->validated('birth_order'),
        );

        return $this->done('Đã thêm con.', $result['warnings']);
    }

    public function updateFamily(UpdateFamilyRequest $request, Family $family): RedirectResponse
    {
        $this->genealogy->updateFamily($request->user(), $family, $request->familyData());

        return $this->done('Đã lưu thông tin hôn nhân.');
    }

    public function destroyFamily(Request $request, Family $family): RedirectResponse
    {
        Gate::authorize('member.manage');
        $this->genealogy->deleteFamily($request->user(), $family);

        return $this->done('Đã xóa gia đình (hồ sơ các thành viên được giữ nguyên).');
    }

    public function removeChild(Request $request, Family $family, Member $child): RedirectResponse
    {
        Gate::authorize('member.manage');
        $this->genealogy->removeChild($request->user(), $family, $child);

        return $this->done('Đã gỡ liên kết con.');
    }

    private function done(string $message, array $warnings = []): RedirectResponse
    {
        return back()->with('status', $message)->with('warnings', $warnings);
    }
}
