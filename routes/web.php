<?php

use App\Http\Controllers\Admin\UserApprovalController;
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

Route::middleware(['auth', 'verified', 'status:active', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('user-approvals', [UserApprovalController::class, 'index'])->name('user-approvals.index');
    Route::patch('user-approvals/{user}', [UserApprovalController::class, 'update'])->name('user-approvals.update');
    Route::get('user-approvals/{user}/support-document', [UserApprovalController::class, 'document'])->name('user-approvals.document');
});

require __DIR__.'/settings.php';
