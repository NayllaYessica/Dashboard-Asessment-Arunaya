<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use Illuminate\View\View;

class PlatformOrganizationController extends Controller
{
    public function __invoke(): View
    {
        $this->authorize('viewAny', Organization::class);

        return view('platform.organizations.index', [
            'organizations' => Organization::query()->orderBy('name')->get(),
        ]);
    }
}
