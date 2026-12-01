<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewMemberOrganizations', Organization::class);

        return view('organizations.index', [
            'organizations' => $request->user()->organizations()
                ->where('organizations.type', Organization::TYPE_RECIPIENT)
                ->wherePivot('status', 'active')
                ->orderBy('organizations.name')
                ->get(),
        ]);
    }

    public function show(Organization $organization): View
    {
        $this->authorize('view', $organization);

        return view('organizations.show', compact('organization'));
    }
}
