<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\InvitationAcceptanceController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\PlatformOrganizationController;
use App\Models\Organization;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('login.store');
});

Route::get('/invitations/{token}', [InvitationAcceptanceController::class, 'show'])
    ->name('invitations.show');
Route::post('/invitations/{token}', [InvitationAcceptanceController::class, 'accept'])
    ->middleware('throttle:6,1')
    ->name('invitations.accept');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/organizations', [OrganizationController::class, 'index'])
        ->middleware('can:viewMemberOrganizations,'.Organization::class)
        ->name('organizations.index');

    Route::get('/organizations/{organization}', [OrganizationController::class, 'show'])
        ->middleware('can:view,organization')
        ->name('organizations.show');

    Route::get('/platform/organizations', PlatformOrganizationController::class)
        ->middleware('can:viewAny,'.Organization::class)
        ->name('platform.organizations.index');
});
