<?php

use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\FacultyController;
use App\Http\Controllers\Admin\ReferenceController;
use App\Http\Controllers\Admin\SystemController;
use App\Http\Controllers\Admin\TermController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Adviser\AdviseeController;
use App\Http\Controllers\Adviser\ProposalController as AdviserProposalController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Chair\AdviserController as ChairAdviserController;
use App\Http\Controllers\Chair\AnalyticsController as ChairAnalyticsController;
use App\Http\Controllers\Chair\CommentController as ChairCommentController;
use App\Http\Controllers\Chair\ProposalController as ChairProposalController;
use App\Http\Controllers\Chair\ReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Student\CommentController as StudentCommentController;
use App\Http\Controllers\Student\ProposalController as StudentProposalController;
use App\Http\Controllers\ThemePreferenceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web routes
|--------------------------------------------------------------------------
| Four role areas, each behind its own middleware. The route prefix and the
| role check sit next to each other on purpose: reading this file top to
| bottom tells you who can reach what without opening a controller.
*/

Route::get('/', LandingController::class)->name('landing');

// Colour theme is a client preference, so it must be writable before sign-in.
// The value is validated and stored by PHP (encrypted cookie), not by hand.
Route::post('/preferences/theme', ThemePreferenceController::class)->name('preferences.theme');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');

    // Failed attempts are counted inside the controller, keyed by email + IP,
    // so a successful sign-in is never throttled and a wrong password is.
    Route::post('/login', [LoginController::class, 'store']);

    Route::get('/register', [RegisterController::class, 'show'])->name('register');

    // Sign-up creates accounts, so it gets the same shape of budget as a
    // sign-in: a handful per minute per IP, enough for a person, useless for
    // an account-creation script.
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:6,1');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Type-ahead for the command palette. The controller scopes every result
    // to the signed-in role; the browser never decides what is searchable.
    Route::get('/search', GlobalSearchController::class)
        ->middleware('throttle:60,1')
        ->name('search');

    Route::middleware('role:student')->prefix('my')->name('student.')->group(function () {
        Route::get('/proposal', [StudentProposalController::class, 'show'])->name('proposal.show');
        Route::post('/proposal', [StudentProposalController::class, 'store'])->name('proposal.store');
        Route::put('/proposal/{proposal}', [StudentProposalController::class, 'update'])->name('proposal.update');
        Route::post('/proposal/{proposal}/submit', [StudentProposalController::class, 'submit'])->name('proposal.submit');

        Route::post('/similarity-preview', [StudentProposalController::class, 'preview'])
            ->middleware('throttle:similarity-preview')
            ->name('similarity.preview');

        Route::post('/proposal/{proposal}/comments', [StudentCommentController::class, 'store'])->name('proposal.comments.store');
        Route::put('/comments/{comment}', [StudentCommentController::class, 'update'])->name('proposal.comments.update');
        Route::delete('/comments/{comment}', [StudentCommentController::class, 'destroy'])->name('proposal.comments.destroy');
    });

    Route::middleware('role:chair')->prefix('chair')->name('chair.')->group(function () {
        Route::get('/proposals', [ChairProposalController::class, 'index'])->name('proposals.index');
        Route::get('/proposals/{proposal}', [ChairProposalController::class, 'show'])->name('proposals.show');
        Route::post('/proposals/{proposal}/review', [ChairProposalController::class, 'startReview'])->name('proposals.review');
        Route::post('/proposals/{proposal}/decision', [ChairProposalController::class, 'decide'])->name('proposals.decide');

        Route::get('/advisers', [ChairAdviserController::class, 'index'])->name('advisers.index');
        Route::post('/groups/{group}/adviser', [ChairAdviserController::class, 'assign'])->name('groups.assign');
        Route::delete('/groups/{group}/adviser', [ChairAdviserController::class, 'unassign'])->name('groups.unassign');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/adviser-load', [ReportController::class, 'adviserLoad'])->name('reports.adviser-load');
        Route::get('/reports/proposal-summary', [ReportController::class, 'proposalSummary'])->name('reports.proposal-summary');
        Route::get('/reports/similarity', [ReportController::class, 'similarityReport'])->name('reports.similarity');

        Route::get('/analytics', [ChairAnalyticsController::class, 'index'])->name('analytics.index');

        Route::post('/proposals/{proposal}/comments', [ChairCommentController::class, 'store'])->name('proposal.comments.store');
        Route::put('/comments/{comment}', [ChairCommentController::class, 'update'])->name('proposal.comments.update');
        Route::delete('/comments/{comment}', [ChairCommentController::class, 'destroy'])->name('proposal.comments.destroy');
    });

    Route::middleware('role:adviser')->prefix('adviser')->name('adviser.')->group(function () {
        Route::get('/advisees', [AdviseeController::class, 'index'])->name('advisees.index');

        Route::get('/proposals/{proposal}', [AdviserProposalController::class, 'show'])->name('proposals.show');
        Route::post('/proposals/{proposal}/review', [AdviserProposalController::class, 'startReview'])->name('proposals.review');

        Route::post('/proposals/{proposal}/comments', [ChairCommentController::class, 'store'])->name('proposal.comments.store');
        Route::put('/comments/{comment}', [ChairCommentController::class, 'update'])->name('proposal.comments.update');
        Route::delete('/comments/{comment}', [ChairCommentController::class, 'destroy'])->name('proposal.comments.destroy');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{user}/password', [UserController::class, 'resetPassword'])->name('users.password');

        Route::get('/terms', [TermController::class, 'index'])->name('terms.index');
        Route::get('/terms/create', [TermController::class, 'create'])->name('terms.create');
        Route::post('/terms', [TermController::class, 'store'])->name('terms.store');
        Route::get('/terms/{term}/edit', [TermController::class, 'edit'])->name('terms.edit');
        Route::put('/terms/{term}', [TermController::class, 'update'])->name('terms.update');
        Route::post('/terms/{term}/activate', [TermController::class, 'activate'])->name('terms.activate');
        Route::delete('/terms/{term}', [TermController::class, 'destroy'])->name('terms.destroy');

        Route::get('/reference', [ReferenceController::class, 'index'])->name('reference.index');
        Route::post('/reference/departments', [ReferenceController::class, 'storeDepartment'])->name('reference.departments.store');
        Route::put('/reference/departments/{department}', [ReferenceController::class, 'updateDepartment'])->name('reference.departments.update');
        Route::delete('/reference/departments/{department}', [ReferenceController::class, 'destroyDepartment'])->name('reference.departments.destroy');
        Route::post('/reference/programs', [ReferenceController::class, 'storeProgram'])->name('reference.programs.store');
        Route::put('/reference/programs/{program}', [ReferenceController::class, 'updateProgram'])->name('reference.programs.update');
        Route::delete('/reference/programs/{program}', [ReferenceController::class, 'destroyProgram'])->name('reference.programs.destroy');
        Route::post('/reference/specializations', [ReferenceController::class, 'storeSpecialization'])->name('reference.specializations.store');
        Route::put('/reference/specializations/{specialization}', [ReferenceController::class, 'updateSpecialization'])->name('reference.specializations.update');
        Route::delete('/reference/specializations/{specialization}', [ReferenceController::class, 'destroySpecialization'])->name('reference.specializations.destroy');

        Route::get('/faculty', [FacultyController::class, 'index'])->name('faculty.index');
        Route::get('/faculty/create', [FacultyController::class, 'create'])->name('faculty.create');
        Route::post('/faculty', [FacultyController::class, 'store'])->name('faculty.store');
        Route::get('/faculty/{faculty}/edit', [FacultyController::class, 'edit'])->name('faculty.edit');
        Route::put('/faculty/{faculty}', [FacultyController::class, 'update'])->name('faculty.update');
        Route::delete('/faculty/{faculty}', [FacultyController::class, 'destroy'])->name('faculty.destroy');
        Route::post('/faculty/{faculty}/specializations', [FacultyController::class, 'attachSpecialization'])->name('faculty.specializations.attach');
        Route::delete('/faculty/{faculty}/specializations/{specialization}', [FacultyController::class, 'detachSpecialization'])->name('faculty.specializations.detach');

        Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
        Route::get('/audit/export', [AuditController::class, 'export'])->name('audit.export');

        Route::get('/system', [SystemController::class, 'index'])->name('system');
        Route::post('/system/backup', [SystemController::class, 'backup'])->name('system.backup');
    });

    // Notifications - available to all authenticated users
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Attachments - available to all authenticated users who can view the proposal
    Route::post('/proposals/{proposal}/attachments', [AttachmentController::class, 'store'])->name('proposals.attachments.store');
    Route::get('/attachments/{attachment}/download', [AttachmentController::class, 'download'])->name('attachments.download');
    Route::delete('/attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');
});
