<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\AcceptInvitationRequest;
use App\Models\Invitation;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class InvitationController extends Controller
{
    public function __construct(private UserManagementService $users) {}

    public function show(string $token): View
    {
        $invitation = $this->findPending($token);

        if (! $invitation) {
            return view('auth.invitation-invalid');
        }

        return view('auth.accept-invitation', ['invitation' => $invitation, 'token' => $token]);
    }

    public function accept(AcceptInvitationRequest $request, string $token): RedirectResponse|View
    {
        $invitation = $this->findPending($token);

        if (! $invitation) {
            return view('auth.invitation-invalid');
        }

        $user = $this->users->acceptInvitation($invitation, $request->validated('name'), $request->validated('password'));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', 'Chào mừng bạn đến với '.config('app.name').'.');
    }

    private function findPending(string $token): ?Invitation
    {
        return Invitation::query()->pending()->where('token_hash', Invitation::hashToken($token))->first();
    }
}
