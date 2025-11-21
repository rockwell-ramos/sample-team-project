<?php

use App\Http\Controllers\PartController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamPartPriceController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\Auth\AuthenticatedSessionController;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/login', [AuthenticatedSessionController::class, 'create'])
    ->name('login');

Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('/dashboard', function () {
        return Inertia::render('Dashboard');
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::middleware('role:system_admin')->group(function () {
        Route::get('/system-parts', [PartController::class, 'index'])->name('system-parts.index');
        Route::get('/parts/export', [PartController::class, 'exportCsv'])->name('parts.export');
        Route::post('/parts/import', [PartController::class, 'import'])->name('parts.import');

        Route::get('/teams', [TeamController::class, 'index'])->name('teams.index');
        Route::get('/teams/export-parts', [TeamController::class, 'exportPartsCsv'])->name('teams.export-parts');
        Route::post('/teams/import-parts', [TeamController::class, 'importPartsCsv'])->name('teams.import-parts');
    });

    Route::middleware('role:team_admin')->group(function () {
        Route::get('/parts/associate', [TeamPartPriceController::class, 'index'])
        ->name('team-parts.associate');
        Route::post('/parts/associate', [TeamPartPriceController::class, 'associate'])->name('team.parts.associate');
        Route::get('/team-price-upload', [TeamPartPriceController::class, 'teamPriceUpload'])
            ->name('team-price-upload');
        Route::get('/team-price-upload/download', [TeamPartPriceController::class, 'downloadTeamPrices'])
            ->name('team-price-upload.download');
        Route::post('/team-price-upload/upload', [TeamPartPriceController::class, 'uploadCsv'])
            ->name('team-price-upload.upload');
        Route::post('/team-price-save-manual', [TeamPartPriceController::class, 'saveManual'])->name('team-price-save-manual');
    });

    Route::middleware('role:team_admin,team_member')->group(function () {
        Route::get('/team-parts/member', [TeamPartPriceController::class, 'memberIndex'])
        ->name('team-parts.member');
    });

    Route::get('/parts/import-status', function () {
        $done = Cache::get("parts_import_done_" . auth()->id(), false);
        return response()->json(['done' => $done]);
    })->name('parts.import-status');
});


require __DIR__.'/auth.php';
