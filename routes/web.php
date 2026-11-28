<?php

use App\Http\Controllers\ApplicationFileController;
use App\Http\Controllers\ApplicationWorkflowController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EiaApplicationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Applicant profile setup right after registration & ongoing profile editing
    Route::middleware(EnsureRole::class.':user')->group(function () {
        Route::get('/profile/setup', [ProfileController::class, 'setup'])->name('profile.setup');
        Route::post('/profile/setup', [ProfileController::class, 'storeSetup'])->name('profile.setup.store');
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    });

    // Applicant-only application list, creation, and phase resubmission
    Route::middleware(EnsureRole::class.':user')->prefix('applications')->name('applications.')->group(function () {
        Route::get('/', [EiaApplicationController::class, 'index'])->name('index');
        Route::get('/create', [EiaApplicationController::class, 'create'])->name('create');
        Route::post('/', [EiaApplicationController::class, 'store'])->name('store');
        Route::post('/{application}/submission', [ApplicationWorkflowController::class, 'submit'])->name('submit');
    });

    // Shared detail & secure file routes (access enforced in controller/policy)
    Route::prefix('applications')->name('applications.')->group(function () {
        Route::get('/{application}', [ApplicationWorkflowController::class, 'show'])->name('show');

        Route::get('/{application}/files/{type}/{id?}', ApplicationFileController::class)
            ->where('type', 'stamp|signature|document|disclosure|disclosure-document|disclosure-evidence|pre-approval|payment-receipt|technical-report|technical-review|certificate|review')
            ->whereNumber('id')
            ->name('file');
    });

    // Every signed-in user sees their own notifications
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/read-all', [NotificationController::class, 'readAll'])->name('readAll');
        Route::get('/{id}', [NotificationController::class, 'show'])->name('show');
        Route::get('/{id}/open', [NotificationController::class, 'open'])->name('open');
        Route::delete('/{id}', [NotificationController::class, 'destroy'])->name('destroy');
    });
});

// Super Admin and Admin routes (categories, users, activity log; document fields next)
require __DIR__.'/admin.php';