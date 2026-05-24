<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\MentorshipController as AdminMentorshipController;
use App\Http\Controllers\Admin\PostingApprovalController;
use App\Http\Controllers\Admin\UserApprovalController;
use App\Http\Controllers\Alumni\EngagementController as AlumniEngagementController;
use App\Http\Controllers\AlumniDirectoryController;
use App\Http\Controllers\Auth\EmailOtpVerificationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DirectMessageController;
use App\Http\Controllers\Employer\PostingController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\MentorshipController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'Home', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::middleware('guest')->group(function () {
    Route::inertia('register/employer', 'auth/RegisterEmployer')->name('register.employer');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email-otp', [EmailOtpVerificationController::class, 'show'])->name('verification.otp.show');
    Route::post('verify-email-otp', [EmailOtpVerificationController::class, 'store'])->middleware('throttle:6,1')->name('verification.otp.store');
    Route::post('verify-email-otp/resend', [EmailOtpVerificationController::class, 'resend'])->middleware('throttle:3,1')->name('verification.otp.resend');
});

Route::middleware(['auth', 'email.verified', 'status:active'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::patch('notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
});

Route::middleware(['auth', 'email.verified', 'status:active', 'role:student,alumni,employer'])->group(function () {
    Route::get('messages', [DirectMessageController::class, 'index'])->name('messages.index');
    Route::post('messages/start', [DirectMessageController::class, 'start'])->name('messages.start');
    Route::get('messages/{conversation}', [DirectMessageController::class, 'show'])->name('messages.show');
    Route::post('messages/{conversation}', [DirectMessageController::class, 'store'])->name('messages.store');
    Route::get('messages/{conversation}/attachments/{message}', [DirectMessageController::class, 'downloadAttachment'])->name('messages.attachments.show');
});

Route::middleware(['auth', 'email.verified', 'status:active', 'role:student,alumni'])->group(function () {
    Route::get('postings', [PostingController::class, 'browse'])->name('postings.index');
    Route::get('postings/{posting}', [PostingController::class, 'showBrowse'])->name('postings.show');
    Route::get('alumni-directory', [AlumniDirectoryController::class, 'index'])->name('alumni-directory.index');
    Route::get('alumni-directory/{user}', [AlumniDirectoryController::class, 'show'])->name('alumni-directory.show');
    Route::get('mentorship', [MentorshipController::class, 'index'])->name('mentorship.index');
    Route::post('mentorship/requests', [MentorshipController::class, 'store'])->name('mentorship.requests.store');
    Route::patch('mentorship/requests/{mentorshipRequest}', [MentorshipController::class, 'update'])->name('mentorship.requests.update');
    Route::get('mentorship/requests/{mentorshipRequest}/messages', [MentorshipController::class, 'messages'])->name('mentorship.messages.show');
    Route::get('mentorship/requests/{mentorshipRequest}/messages/attachments/{message}', [MentorshipController::class, 'downloadMessageAttachment'])->name('mentorship.messages.attachments.show');
    Route::post('mentorship/requests/{mentorshipRequest}/messages', [MentorshipController::class, 'storeMessage'])->name('mentorship.messages.store');
    Route::get('events', [EventController::class, 'index'])->name('events.index');
    Route::get('events/{event}', [EventController::class, 'show'])->name('events.show');
});

Route::middleware(['auth', 'email.verified', 'status:active', 'role:alumni'])->group(function () {
    Route::post('events/{event}/registrations', [EventController::class, 'register'])->name('events.registrations.store');
    Route::delete('events/{event}/registrations', [EventController::class, 'unregister'])->name('events.registrations.destroy');
});

Route::middleware(['auth', 'email.verified', 'status:active', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('dashboard', AdminDashboardController::class)->name('dashboard');
    Route::get('user-approvals', [UserApprovalController::class, 'index'])->name('user-approvals.index');
    Route::patch('user-approvals/{user}', [UserApprovalController::class, 'update'])->name('user-approvals.update');
    Route::get('user-approvals/{user}/support-document', [UserApprovalController::class, 'document'])->name('user-approvals.document');
    Route::get('posting-approvals', [PostingApprovalController::class, 'index'])->name('posting-approvals.index');
    Route::patch('posting-approvals/{posting}', [PostingApprovalController::class, 'update'])->name('posting-approvals.update');
    Route::get('mentorship', AdminMentorshipController::class)->name('mentorship.index');
    Route::get('events', [AdminEventController::class, 'index'])->name('events.index');
    Route::post('events', [AdminEventController::class, 'store'])->name('events.store');
    Route::patch('events/{event}', [AdminEventController::class, 'update'])->name('events.update');
    Route::delete('events/{event}', [AdminEventController::class, 'destroy'])->name('events.destroy');
});

Route::middleware(['auth', 'email.verified', 'status:active', 'role:employer'])->prefix('employer')->name('employer.')->group(function () {
    Route::get('postings', [PostingController::class, 'index'])->name('postings.index');
    Route::get('postings/create', [PostingController::class, 'create'])->name('postings.create');
    Route::post('postings', [PostingController::class, 'store'])->name('postings.store');
    Route::patch('postings/{posting}/renew', [PostingController::class, 'renew'])->name('postings.renew');
    Route::patch('postings/{posting}', [PostingController::class, 'update'])->name('postings.update');
    Route::delete('postings/{posting}', [PostingController::class, 'destroy'])->name('postings.destroy');
});

Route::middleware(['auth', 'email.verified', 'status:active', 'role:alumni'])->prefix('alumni')->name('alumni.')->group(function () {
    Route::get('engagement', AlumniEngagementController::class)->name('engagement');
    Route::get('postings', [PostingController::class, 'index'])->name('postings.index');
    Route::get('postings/create', [PostingController::class, 'create'])->name('postings.create');
    Route::post('postings', [PostingController::class, 'store'])->name('postings.store');
    Route::patch('postings/{posting}/renew', [PostingController::class, 'renew'])->name('postings.renew');
    Route::patch('postings/{posting}', [PostingController::class, 'update'])->name('postings.update');
    Route::delete('postings/{posting}', [PostingController::class, 'destroy'])->name('postings.destroy');
});

require __DIR__.'/settings.php';
