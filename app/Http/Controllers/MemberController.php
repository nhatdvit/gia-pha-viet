<?php

namespace App\Http\Controllers;

use App\Enums\Gender;
use App\Enums\MemberStatus;
use App\Enums\PrivacyLevel;
use App\Http\Requests\LinkUserRequest;
use App\Http\Requests\StoreMemberRequest;
use App\Http\Requests\UpdateMemberRequest;
use App\Models\ActivityLog;
use App\Models\Member;
use App\Models\User;
use App\Services\EventCalendarService;
use App\Services\GenealogyService;
use App\Services\MemberService;
use App\Support\VietnameseText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function __construct(private MemberService $service, private GenealogyService $genealogy) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Member::class);

        $q = VietnameseText::normalize($request->string('q')->toString());
        $generation = $request->integer('generation') ?: null;
        $status = MemberStatus::tryFrom($request->string('status')->toString());
        $gender = Gender::tryFrom($request->string('gender')->toString());

        $members = Member::query()
            ->select(['id', 'uuid', 'full_name', 'display_name', 'gender', 'generation', 'status', 'birth_date', 'birth_precision', 'death_date', 'death_precision', 'avatar_path', 'updated_at'])
            ->when($q !== '', function ($query) use ($q) {
                foreach (explode(' ', $q) as $word) {
                    $query->where('search_name', 'like', '%'.VietnameseText::escapeLike($word).'%');
                }
            })
            ->when($generation, fn ($query) => $query->where('generation', $generation))
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->when($gender, fn ($query) => $query->where('gender', $gender->value))
            ->orderByRaw('generation IS NULL')
            ->orderBy('generation')
            ->orderBy('full_name')
            ->paginate(20)
            ->withQueryString();

        return view('members.index', [
            'members' => $members,
            'generations' => Member::query()->whereNotNull('generation')->distinct()->orderBy('generation')->pluck('generation'),
            'filters' => ['q' => $request->string('q')->toString(), 'generation' => $generation, 'status' => $status?->value, 'gender' => $gender?->value],
            'statuses' => MemberStatus::cases(),
            'genders' => Gender::cases(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Member::class);

        return view('members.create', ['member' => new Member(['gender' => 'unknown', 'status' => 'living', 'privacy_level' => 'private']), 'fullEdit' => true] + $this->formOptions());
    }

    public function store(StoreMemberRequest $request): RedirectResponse
    {
        $member = $this->service->create($request->user(), $request->memberData(), $request->file('avatar'));

        return redirect()->route('members.show', $member)->with('status', 'Đã thêm thành viên.');
    }

    public function show(Member $member): View
    {
        Gate::authorize('view', $member);

        $isAdmin = auth()->user()->can('link', $member);

        $parentLinks = $this->genealogy->parentLinksOf($member);

        return view('members.show', [
            'member' => $member,
            'nextMemorial' => $member->status === MemberStatus::Deceased ? app(EventCalendarService::class)->nextMemorial($member) : null,
            'families' => $this->genealogy->familiesOf($member),
            'parentLinks' => $parentLinks,
            'siblings' => $this->genealogy->siblingsOf($member, $parentLinks),
            'linkedUser' => $member->user()->first(),
            'linkableUsers' => $isAdmin ? User::query()->whereNull('member_id')->orderBy('name')->get(['id', 'name', 'email', 'phone']) : collect(),
        ]);
    }

    public function edit(Member $member): View
    {
        Gate::authorize('update', $member);

        return view('members.edit', ['member' => $member, 'fullEdit' => auth()->user()->can('member.manage')] + $this->formOptions());
    }

    public function update(UpdateMemberRequest $request, Member $member): RedirectResponse
    {
        $this->service->update($request->user(), $member, $request->memberData(), $request->file('avatar'), $request->boolean('remove_avatar'));

        return redirect()->route('members.show', $member)->with('status', 'Đã lưu thông tin.');
    }

    public function destroy(Request $request, Member $member): RedirectResponse
    {
        Gate::authorize('delete', $member);
        $this->service->delete($request->user(), $member);

        return redirect()->route('members.index')->with('status', 'Đã xóa thành viên.');
    }

    public function history(Member $member): View
    {
        Gate::authorize('viewHistory', $member);

        $logs = ActivityLog::query()
            ->with('user:id,name')
            ->where('subject_type', $member->getMorphClass())
            ->where('subject_id', $member->id)
            ->latest('id')
            ->paginate(20);

        return view('members.history', ['member' => $member, 'logs' => $logs]);
    }

    public function link(LinkUserRequest $request, Member $member): RedirectResponse
    {
        $this->service->linkUser($request->user(), $member, User::findOrFail($request->validated('user_id')));

        return back()->with('status', 'Đã liên kết tài khoản.');
    }

    public function unlink(Request $request, Member $member): RedirectResponse
    {
        Gate::authorize('link', $member);
        $this->service->unlinkUser($request->user(), $member);

        return back()->with('status', 'Đã gỡ liên kết tài khoản.');
    }

    private function formOptions(): array
    {
        return ['genders' => Gender::cases(), 'statuses' => MemberStatus::cases(), 'privacyLevels' => PrivacyLevel::cases()];
    }
}
