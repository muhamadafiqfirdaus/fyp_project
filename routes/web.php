<?php

use App\Http\Controllers\Admin\UserApprovalController;
use App\Http\Controllers\Admin\PostingApprovalController;
use App\Http\Controllers\AlumniDirectoryController;
use App\Http\Controllers\Employer\PostingController;
use App\Http\Controllers\MentorshipController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'Welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::middleware('guest')->group(function () {
    Route::inertia('register/employer', 'auth/RegisterEmployer')->name('register.employer');
});

Route::middleware(['auth', 'verified', 'status:active'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

Route::middleware(['auth', 'verified', 'status:active', 'role:student,alumni'])->group(function () {
    Route::get('postings', [PostingController::class, 'browse'])->name('postings.index');
    Route::get('postings/{posting}', [PostingController::class, 'showBrowse'])->name('postings.show');
    Route::get('alumni-directory', [AlumniDirectoryController::class, 'index'])->name('alumni-directory.index');
    Route::get('alumni-directory/{user}', [AlumniDirectoryController::class, 'show'])->name('alumni-directory.show');
    Route::get('mentorship', [MentorshipController::class, 'index'])->name('mentorship.index');
    Route::get('mentorship/requests', [MentorshipController::class, 'requests'])->name('mentorship.requests.index');
    Route::post('mentorship/requests', [MentorshipController::class, 'store'])->name('mentorship.requests.store');
    Route::patch('mentorship/requests/{mentorshipRequest}', [MentorshipController::class, 'update'])->name('mentorship.requests.update');
    Route::get('mentorship/requests/{mentorshipRequest}/messages', [MentorshipController::class, 'messages'])->name('mentorship.messages.show');
    Route::post('mentorship/requests/{mentorshipRequest}/messages', [MentorshipController::class, 'storeMessage'])->name('mentorship.messages.store');
});

Route::middleware(['auth', 'verified', 'status:active', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('user-approvals', [UserApprovalController::class, 'index'])->name('user-approvals.index');
    Route::patch('user-approvals/{user}', [UserApprovalController::class, 'update'])->name('user-approvals.update');
    Route::get('user-approvals/{user}/support-document', [UserApprovalController::class, 'document'])->name('user-approvals.document');
    Route::get('posting-approvals', [PostingApprovalController::class, 'index'])->name('posting-approvals.index');
    Route::patch('posting-approvals/{posting}', [PostingApprovalController::class, 'update'])->name('posting-approvals.update');
});

Route::middleware(['auth', 'verified', 'status:active', 'role:employer'])->prefix('employer')->name('employer.')->group(function () {
    Route::get('postings', [PostingController::class, 'index'])->name('postings.index');
    Route::post('postings', [PostingController::class, 'store'])->name('postings.store');
    Route::patch('postings/{posting}', [PostingController::class, 'update'])->name('postings.update');
    Route::delete('postings/{posting}', [PostingController::class, 'destroy'])->name('postings.destroy');
});

Route::middleware(['auth', 'verified', 'status:active', 'role:alumni'])->prefix('alumni')->name('alumni.')->group(function () {
    Route::get('postings', [PostingController::class, 'index'])->name('postings.index');
    Route::post('postings', [PostingController::class, 'store'])->name('postings.store');
    Route::patch('postings/{posting}', [PostingController::class, 'update'])->name('postings.update');
    Route::delete('postings/{posting}', [PostingController::class, 'destroy'])->name('postings.destroy');
});

require __DIR__.'/settings.php';
