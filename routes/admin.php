<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\ApplicationWorkflowController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentFieldController;
use App\Http\Controllers\EiaApplicationController;
use App\Http\Controllers\EiaCategoryController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('admin')->group(function () {

    // Admin and Super Admin
    Route::middleware(EnsureRole::class.':admin,super_admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('admin.dashboard');
        Route::get('/applications', [EiaApplicationController::class, 'index'])->name('admin.applications.index');

        // Send disclosure / pre-approval documents, accept/decline phases, and issue certificate
        Route::post('/applications/{application}/disclosure-document', [ApplicationWorkflowController::class, 'sendDisclosureDocument'])->name('applications.disclosure-document');
        Route::post('/applications/{application}/pre-approval', [ApplicationWorkflowController::class, 'sendPreApproval'])->name('applications.pre-approval');
        Route::post('/applications/{application}/decision', [ApplicationWorkflowController::class, 'decide'])->name('applications.decide');
        Route::post('/applications/{application}/certificate', [ApplicationWorkflowController::class, 'issue'])->name('applications.issue');
    });

    // Super Admin only
    Route::middleware(EnsureRole::class.':super_admin')->group(function () {
        Route::post('/applications/{application}/review-type', [ApplicationWorkflowController::class, 'assignReviewType'])->name('admin.applications.review-type');
        Route::resource('categories', EiaCategoryController::class);
        Route::resource('users', UserController::class);

        // Supporting document fields on the application form
        Route::post('document-fields/{documentField}/move', [DocumentFieldController::class, 'move'])->name('document-fields.move');
        Route::resource('document-fields', DocumentFieldController::class)->parameters(['document-fields' => 'documentField']);

        // Read-only on purpose: an audit trail that can be edited or deleted proves nothing
        Route::get('/activity-log', [ActivityLogController::class, 'index'])->name('activity.index');
        Route::get('/activity-log/{log}', [ActivityLogController::class, 'show'])->name('activity.show');
    });
});