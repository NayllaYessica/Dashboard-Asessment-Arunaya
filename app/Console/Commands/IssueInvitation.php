<?php

namespace App\Console\Commands;

use App\Models\Invitation;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\PlatformRoleAssignment;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class IssueInvitation extends Command
{
    protected $signature = 'arunaya:invite
        {email : Email address being invited}
        {scope : recipient or manager}
        {--organization= : Recipient organization ID}
        {--expires=7 : Invitation lifetime in days (1-30)}';

    protected $description = 'Issue a single-use invitation from a trusted console';

    public function handle(): int
    {
        $email = mb_strtolower(trim($this->argument('email')));
        $scope = $this->argument('scope');
        $expiresIn = filter_var($this->option('expires'), FILTER_VALIDATE_INT);

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('A valid email address is required.');

            return self::FAILURE;
        }

        if (! in_array($scope, [Invitation::SCOPE_RECIPIENT, Invitation::SCOPE_MANAGER], true)) {
            $this->error('Scope must be recipient or manager.');

            return self::FAILURE;
        }

        if ($expiresIn === false || $expiresIn < 1 || $expiresIn > 30) {
            $this->error('Invitation expiry must be between 1 and 30 days.');

            return self::FAILURE;
        }

        $organization = null;
        $organizationId = $this->option('organization');

        if ($scope === Invitation::SCOPE_RECIPIENT) {
            $organization = Organization::query()
                ->whereKey($organizationId)
                ->where('type', Organization::TYPE_RECIPIENT)
                ->first();

            if (! $organization) {
                $this->error('A valid recipient organization is required.');

                return self::FAILURE;
            }

            $existingUser = User::where('email', $email)->first();
            if ($existingUser && $existingUser->organizationMemberships()
                ->where('organization_id', $organization->id)
                ->where('status', OrganizationMembership::STATUS_ACTIVE)
                ->exists()) {
                $this->error('This user is already an active member of that organization.');

                return self::FAILURE;
            }
        } elseif ($organizationId !== null) {
            $this->error('A manager invitation cannot be scoped to an organization.');

            return self::FAILURE;
        }

        $existingUser = User::where('email', $email)->first();
        if ($scope === Invitation::SCOPE_MANAGER && $existingUser
            && $existingUser->hasPlatformRole(PlatformRoleAssignment::ROLE_MANAGER)) {
            $this->error('This user is already a platform manager.');

            return self::FAILURE;
        }

        $token = Str::random(64);

        Invitation::create([
            'email' => $email,
            'scope' => $scope,
            'organization_id' => $organization?->id,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDays($expiresIn),
        ]);

        $url = URL::route('invitations.show', ['token' => $token]);
        $this->info('Invitation created. Deliver this link privately; it is not emailed.');
        $this->line($url);

        return self::SUCCESS;
    }
}
