<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CandidateController;
use App\Http\Controllers\Admin\ElectionPhaseController;
use App\Http\Controllers\Admin\RegionalDataController;
use App\Http\Controllers\Admin\VoterTabulationController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\VotingBoothController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingPageController::class, 'index'])->name('landing');

// Digital Voting Booth (Bilik Suara Elektronik)
Route::prefix('bilik-suara')->name('voting-booth.')->group(function () {
    Route::get('/', [VotingBoothController::class, 'index'])->name('index');
    Route::post('/verify-nik', [VotingBoothController::class, 'verifyNik'])
        ->middleware('throttle:30,1')
        ->name('verify-nik');
    Route::post('/submit-vote', [VotingBoothController::class, 'submitVote'])
        ->middleware('throttle:20,1')
        ->name('submit-vote');
});

// Framework fallback alias for standard auth redirects
Route::get('/login', fn () => redirect()->route('admin.login'))->name('login');

// Admin Authentication Routes
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.submit');

    // Protected Admin Routes
    Route::middleware(['auth', 'superadmin'])->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

        // Super Admin Dashboard Overview
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Module 1: Election Phase Control
        Route::get('/phases', [ElectionPhaseController::class, 'index'])->name('phases.index');
        Route::put('/phases', [ElectionPhaseController::class, 'update'])->name('phases.update');

        // Module 2: Candidate Management (CRUD)
        Route::resource('candidates', CandidateController::class)->except(['show']);

        // Module 3: Regional & TPS Data Governance
        Route::get('/regions', [RegionalDataController::class, 'index'])->name('regions.index');

        // Module 4: Voter (DPT) Governance
        Route::get('/voters', [VoterTabulationController::class, 'indexVoters'])->name('voters.index');

        // Module 5: Tabulation & Publication Governance
        Route::get('/tabulation', [VoterTabulationController::class, 'indexTabulation'])->name('tabulation.index');
        Route::post('/tabulation/toggle', [VoterTabulationController::class, 'togglePublication'])->name('tabulation.toggle');

        // Module 6: Audit Logging
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });
});
