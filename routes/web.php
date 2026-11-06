<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\CandidateController;
use App\Http\Controllers\Admin\CitizenReportController as AdminCitizenReportController;
use App\Http\Controllers\Admin\ElectionPhaseController;
use App\Http\Controllers\Admin\RegionalDataController;
use App\Http\Controllers\Admin\VoterTabulationController;
use App\Http\Controllers\CitizenReportController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\VotingBoothController;
use App\Http\Controllers\VotingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingPageController::class, 'index'])->name('landing');
Route::post('/citizen-reports', [CitizenReportController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('citizen-reports.store');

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

// Framework fallback name placeholder: the standard /login stays opaque and
// answers 404 like a nonexistent page. The only admin entry is the secret
// path linked from the header button.
Route::get('/login', fn () => abort(404))->name('login');

// Geospatial and Tabulation API Endpoints
Route::prefix('api')->name('api.')->group(function () {
    Route::get('/districts/{district}/villages', [VotingController::class, 'getDistrictVillages'])
        ->middleware('throttle:60,1')
        ->name('district.villages');

    Route::get('/villages/{village}/rekapitulasi', [VotingController::class, 'getVillageRecapitulation'])
        ->middleware('throttle:60,1')
        ->name('village.rekapitulasi');
});

// Public Storage Static Fallback (guarantees uploaded candidate photos and media are accessible even if symlink is unavailable)
Route::get('/storage/{path}', function (string $path) {
    if (str_contains($path, '..') || ! Storage::disk('public')->exists($path)) {
        abort(404);
    }

    return Storage::disk('public')->response($path);
})->where('path', '.*')->name('storage.local');

// Admin Authentication Routes (Secret path via config/app.php: admin_login_path)
// SECURITY: routes are only registered when ADMIN_LOGIN_PATH is explicitly set
// in .env. No default fallback: unset environment means no login endpoint (404).
$adminLoginPath = trim((string) config('app.admin_login_path', ''), " \t\n\r/");
Route::name('admin.')->group(function () use ($adminLoginPath) {
    if ($adminLoginPath === '') {
        return;
    }

    Route::get($adminLoginPath, [AdminAuthController::class, 'showLoginForm'])->name('login');
    Route::post($adminLoginPath, [AdminAuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.submit');
});

// Protected Admin Routes (throttled at 120 req/min for operational safety).
// Uniform 404 policy: no separate "auth" middleware here — Authenticate would
// leak a 401/302 for guests. EnsureSuperAdmin alone denies guests and
// non-superadmin users with an identical, indistinguishable 404.
Route::prefix('admin')->name('admin.')->middleware(['superadmin', 'throttle:120,1'])->group(function () {
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

    // Super Admin Dashboard Overview
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Module 1: Election Phase Control
    Route::get('/phases', [ElectionPhaseController::class, 'index'])->name('phases.index');
    Route::put('/phases', [ElectionPhaseController::class, 'update'])->name('phases.update');

    // Module 2: Candidate Management (CRUD)
    Route::get('candidates/village/{village}', [CandidateController::class, 'villageCandidates'])->name('candidates.village');
    Route::resource('candidates', CandidateController::class)->except(['show']);

    // Module 3: Regional & TPS Data Governance
    Route::get('/regions', [RegionalDataController::class, 'index'])->name('regions.index');

    // Module 4: Voter (DPT) Governance
    Route::get('/voters', [VoterTabulationController::class, 'indexVoters'])->name('voters.index');

    // Module 5: Citizen Relocation Reports ("Tambah Pengguna") — manual verification workflow
    Route::get('/citizen-reports', [AdminCitizenReportController::class, 'index'])->name('citizen-reports.index');
    Route::post('/citizen-reports/{report}/approve', [AdminCitizenReportController::class, 'approve'])->name('citizen-reports.approve');
    Route::post('/citizen-reports/{report}/reject', [AdminCitizenReportController::class, 'reject'])->name('citizen-reports.reject');
    Route::post('/citizen-reports/{report}/revoke', [AdminCitizenReportController::class, 'revoke'])->name('citizen-reports.revoke');
});
