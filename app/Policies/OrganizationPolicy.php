<?php

namespace App\Policies;

use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\PlatformRoleAssignment;
use App\Models\User;

class OrganizationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPlatformRole(PlatformRoleAssignment::ROLE_MANAGER);
    }

    public function viewMemberOrganizations(User $user): bool
    {
        return $user->organizationMemberships()
            ->where('status', OrganizationMembership::STATUS_ACTIVE)
            ->whereHas('organization', fn ($query) => $query->where('type', Organization::TYPE_RECIPIENT))
            ->exists();
    }

    public function view(User $user, Organization $organization): bool
    {
        if ($user->hasPlatformRole(PlatformRoleAssignment::ROLE_MANAGER)) {
            return true;
        }

        return $organization->type === Organization::TYPE_RECIPIENT
            && $user->organizationMemberships()
                ->where('organization_id', $organization->id)
                ->where('status', OrganizationMembership::STATUS_ACTIVE)
                ->exists();
    }
}
