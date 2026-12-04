<?php

use App\Http\Controllers\InvitationController;
use App\Http\Controllers\OrganisationController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamInvitationController;
use App\Http\Controllers\TeamMemberController;
use App\Http\Middleware\EnsureHasOrganisation;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::get('invitations/{invitation}', [InvitationController::class, 'show'])
    ->middleware('signed')
    ->name('invitations.show');

Route::middleware(['auth'])->group(function () {
    Route::post('invitations/{invitation}/accept', [InvitationController::class, 'accept'])
        ->middleware(['signed', 'throttle:10,1'])
        ->name('invitations.accept');
    Route::post('invitations/{invitation}/decline', [InvitationController::class, 'decline'])
        ->middleware(['signed', 'throttle:10,1'])
        ->name('invitations.decline');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::middleware(EnsureHasOrganisation::class)->group(function () {
        Route::inertia('dashboard', 'Dashboard')->name('dashboard');

        Route::get('team', [TeamController::class, 'index'])->name('team.index');
        Route::patch('team/{user}/role', [TeamMemberController::class, 'updateRole'])->name('team.members.update-role');
        Route::patch('team/{user}/manager', [TeamMemberController::class, 'updateManager'])->name('team.members.update-manager');
        Route::delete('team/{user}', [TeamMemberController::class, 'destroy'])->name('team.members.destroy');

        Route::post('team/invitations', [TeamInvitationController::class, 'store'])
            ->middleware('throttle:20,1')
            ->name('team.invitations.store');
        Route::post('team/invitations/{invitation}/resend', [TeamInvitationController::class, 'resend'])
            ->middleware('throttle:20,1')
            ->name('team.invitations.resend');
        Route::delete('team/invitations/{invitation}', [TeamInvitationController::class, 'destroy'])
            ->name('team.invitations.destroy');
    });

    Route::get('organisations/create', [OrganisationController::class, 'create'])->name('organisations.create');
    Route::post('organisations', [OrganisationController::class, 'store'])->name('organisations.store');
});

require __DIR__.'/settings.php';
