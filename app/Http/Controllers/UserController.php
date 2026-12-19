<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\InviteUserRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Models\Invitation;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private UserManagementService $service) {}

    public function index(): View
    {
        return view('users.index', [
            'users' => User::query()->orderBy('name')->paginate(20),
            'invitations' => Invitation::query()->pending()->with('inviter:id,name')->latest()->get(),
            'roles' => UserRole::cases(),
        ]);
    }

    public function invite(InviteUserRequest $request): RedirectResponse
    {
        [$invitation, $url] = $this->service->invite($request->user(), $request->validated('email'), UserRole::from($request->validated('role')));

        if ($invitation->email) {
            return back()->with('status', 'Đã gửi lời mời tới '.$invitation->email.'.');
        }

        return back()->with('status', 'Đã tạo lời mời.')
            ->with('share_link', ['url' => $url, 'for' => $invitation->phone, 'label' => 'Đường dẫn mời']);
    }

    public function passwordLink(Request $request, User $user): RedirectResponse
    {
        $url = $this->service->passwordLink($request->user(), $user);

        return back()->with('share_link', ['url' => $url, 'for' => $user->name, 'label' => 'Đường dẫn đặt mật khẩu mới']);
    }

    public function updateRole(UpdateRoleRequest $request, User $user): RedirectResponse
    {
        $this->service->changeRole($request->user(), $user, UserRole::from($request->validated('role')));

        return back()->with('status', 'Đã cập nhật vai trò.');
    }

    public function disable(Request $request, User $user): RedirectResponse
    {
        $this->service->disable($request->user(), $user);

        return back()->with('status', 'Đã vô hiệu hóa tài khoản.');
    }

    public function enable(Request $request, User $user): RedirectResponse
    {
        $this->service->enable($request->user(), $user);

        return back()->with('status', 'Đã kích hoạt lại tài khoản.');
    }

    public function revokeInvitation(Request $request, Invitation $invitation): RedirectResponse
    {
        $this->service->revokeInvitation($request->user(), $invitation);

        return back()->with('status', 'Đã thu hồi lời mời.');
    }
}
