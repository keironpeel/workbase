<?php

use App\Http\Controllers\OrganisationController;
use App\Http\Middleware\EnsureHasOrganisation;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::middleware(EnsureHasOrganisation::class)->group(function () {
        Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    });

    Route::get('organisations/create', [OrganisationController::class, 'create'])->name('organisations.create');
    Route::post('organisations', [OrganisationController::class, 'store'])->name('organisations.store');
});

require __DIR__.'/settings.php';
