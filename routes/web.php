<?php

use App\Http\Controllers\OrganisationController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamMemberController;
use App\Http\Middleware\EnsureHasOrganisation;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::middleware(EnsureHasOrganisation::class)->group(function () {
        Route::inertia('dashboard', 'Dashboard')->name('dashboard');

        Route::get('team', [TeamController::class, 'index'])->name('team.index');
        Route::patch('team/{user}/role', [TeamMemberController::class, 'updateRole'])->name('team.members.update-role');
        Route::patch('team/{user}/manager', [TeamMemberController::class, 'updateManager'])->name('team.members.update-manager');
        Route::delete('team/{user}', [TeamMemberController::class, 'destroy'])->name('team.members.destroy');
    });

    Route::get('organisations/create', [OrganisationController::class, 'create'])->name('organisations.create');
    Route::post('organisations', [OrganisationController::class, 'store'])->name('organisations.store');
});

require __DIR__.'/settings.php';
