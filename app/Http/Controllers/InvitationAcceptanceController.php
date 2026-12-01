<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\PlatformRoleAssignment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InvitationAcceptanceController extends Controller
{
    public function show(Request $request, string $token): View
    {
        $invitation = $this->findInvitation($token);
        $user = Auth::user();

        if ($user && mb_strtolower($user->email) !== $invitation->email) {
            abort(403);
        }

        $existingAccount = User::where('email', $invitation->email)->exists();

        if ($existingAccount && ! $user) {
            $request->session()->put('url.intended', route('invitations.show', $token));
        }

        return view('invitations.accept', [
            'invitation' => $invitation,
            'existingAccount' => $existingAccount,
            'authenticatedUser' => $user !== null,
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $invitation = $this->findInvitation($token);
        $existingUser = User::where('email', $invitation->email)->first();
        $user = Auth::user();

        if ($existingUser && ! $user) {
            return redirect()->guest(route('login'));
        }

        if ($user && mb_strtolower($user->email) !== $invitation->email) {
            abort(403);
        }

        if ($existingUser && $user?->isNot($existingUser)) {
            abort(403);
        }

        $validated = $existingUser ? [] : $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $acceptedUser = DB::transaction(function () use ($token, $validated, $user): User {
            $invitation = Invitation::query()
                ->where('token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->first();

            abort_unless(
                $invitation
                && $invitation->accepted_at === null
                && $invitation->expires_at->isFuture(),
                404
            );

            $acceptedUser = $user ?? User::where('email', $invitation->email)->first();

            if (! $acceptedUser) {
                $acceptedUser = User::create([
                    'name' => $validated['name'],
                    'email' => $invitation->email,
                    'password' => $validated['password'],
                ]);
            } elseif ($user?->isNot($acceptedUser)) {
                abort(403);
            }

            if ($invitation->scope === Invitation::SCOPE_RECIPIENT) {
                $organization = $invitation->organization;
                abort_unless($organization?->type === Organization::TYPE_RECIPIENT, 404);

                $membership = OrganizationMembership::firstOrNew([
                    'user_id' => $acceptedUser->id,
                    'organization_id' => $organization->id,
                ]);
                $membership->status = OrganizationMembership::STATUS_ACTIVE;
                $membership->save();
            } elseif ($invitation->scope === Invitation::SCOPE_MANAGER) {
                PlatformRoleAssignment::firstOrCreate(
                    [
                        'user_id' => $acceptedUser->id,
                        'role' => PlatformRoleAssignment::ROLE_MANAGER,
                    ],
                    ['assigned_by' => $invitation->invited_by]
                );
            } else {
                abort(404);
            }

            $invitation->accepted_at = now();
            $invitation->save();

            return $acceptedUser;
        });

        if (! Auth::check()) {
            Auth::login($acceptedUser);
        }

        $request->session()->regenerate();

        if ($invitation->scope === Invitation::SCOPE_RECIPIENT) {
            return redirect()->route('organizations.show', $invitation->organization);
        }

        return redirect()->route('platform.organizations.index');
    }

    private function findInvitation(string $token): Invitation
    {
        $invitation = Invitation::query()
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('accepted_at')
            ->first();

        abort_unless($invitation && $invitation->expires_at->isFuture(), 404);

        return $invitation;
    }
}
