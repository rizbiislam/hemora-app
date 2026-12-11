<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AccountController::class, 'loginForm'])->name('login');
    Route::post('/login', [AccountController::class, 'login'])->middleware('throttle:6,1');
    Route::get('/register', [AccountController::class, 'registerForm'])->name('register');
    Route::post('/register', [AccountController::class, 'register'])->middleware('throttle:4,1');
});

Route::get('/setup', [AccountController::class, 'setupForm'])->name('setup');
Route::post('/setup', [AccountController::class, 'setupAdmin'])->middleware('throttle:3,1');

Route::middleware(['auth', 'account.active'])->group(function (): void {
    Route::post('/logout', [AccountController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->middleware('role:public')->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->middleware('role:public')->name('profile.update');
    Route::get('/donors', [DashboardController::class, 'donors'])
        ->middleware('role:coordinator,admin')
        ->name('donors.index');
    Route::get('/requests', [DashboardController::class, 'requests'])->name('requests.index');
    Route::get('/requests/create', [DashboardController::class, 'createRequestForm'])
        ->middleware('role:public')
        ->name('requests.create');
    Route::post('/requests', [DashboardController::class, 'createRequest'])
        ->middleware('role:public')
        ->name('requests.store');
    Route::get('/requests/{bloodRequest}', [DashboardController::class, 'showRequest'])->name('requests.show');
    Route::post('/requests/{bloodRequest}/claim', [DashboardController::class, 'claimRequest'])
        ->middleware('role:coordinator')
        ->name('requests.claim');
    Route::post('/requests/{bloodRequest}/messages', [DashboardController::class, 'sendMessage'])
        ->name('requests.messages.store');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/approvals', [DashboardController::class, 'approvals'])->name('approvals');
        Route::post('/users/{user}/approve', [DashboardController::class, 'approveUser'])->name('users.approve');
        Route::post('/users/{user}/reject', [DashboardController::class, 'rejectUser'])->name('users.reject');
        Route::post('/requests/{bloodRequest}/approve', [DashboardController::class, 'approveRequest'])->name('requests.approve');
        Route::get('/audit', [DashboardController::class, 'auditLog'])->name('audit');
        Route::get('/backup', [BackupController::class, 'export'])->middleware('throttle:2,1')->name('backup');
    });

    Route::post('/donors/{donor}/donations', [DashboardController::class, 'recordDonation'])
        ->middleware('role:coordinator,admin')
        ->name('donations.store');
});
