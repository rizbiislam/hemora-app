<?php

use App\Http\Controllers\AbuseReportController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DirectChatController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportExportController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::get('/locale/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['en', 'bn'], true), 404);
    session(['locale' => $locale]);

    return back()->withCookie(cookie('roktodesk_locale', $locale, 60 * 24 * 365));
})->name('locale.switch');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AccountController::class, 'loginForm'])->name('login');
    Route::post('/login', [AccountController::class, 'login'])->middleware('throttle:roktodesk-login');
    Route::get('/register', [AccountController::class, 'registerForm'])->name('register');
    Route::post('/register', [AccountController::class, 'register'])->middleware('throttle:roktodesk-register');
});

Route::get('/setup', [AccountController::class, 'setupForm'])->name('setup');
Route::post('/setup', [AccountController::class, 'setupAdmin'])->middleware('throttle:3,1');

Route::middleware(['auth', 'account.active'])->group(function (): void {
    Route::post('/logout', [AccountController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/donors', [DashboardController::class, 'donors'])
        ->middleware('role:coordinator,admin')
        ->name('donors.index');
    Route::get('/custom-reports', [ReportExportController::class, 'index'])
        ->middleware('role:coordinator,admin')
        ->name('custom-reports.index');
    Route::get('/custom-reports/download', [ReportExportController::class, 'download'])
        ->middleware('role:coordinator,admin')
        ->name('custom-reports.download');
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
    Route::patch('/requests/{bloodRequest}/status', [DashboardController::class, 'updateRequestStatus'])
        ->name('requests.status');
    Route::post('/requests/{bloodRequest}/messages', [DashboardController::class, 'sendMessage'])
        ->middleware('throttle:roktodesk-chat')
        ->name('requests.messages.store');

    Route::prefix('chats')->name('chats.')->group(function (): void {
        Route::get('/', [DirectChatController::class, 'index'])->name('index');
        Route::post('/', [DirectChatController::class, 'store'])->name('store');
        Route::get('/{directChat}', [DirectChatController::class, 'show'])->name('show');
        Route::get('/{directChat}/messages', [DirectChatController::class, 'messagesJson'])->name('messages.index');
        Route::post('/{directChat}/messages', [DirectChatController::class, 'sendMessage'])
            ->middleware('throttle:roktodesk-chat')
            ->name('messages.store');
    });

    Route::prefix('reports')->name('reports.')->group(function (): void {
        Route::get('/', [AbuseReportController::class, 'index'])->name('index');
        Route::post('/', [AbuseReportController::class, 'store'])
            ->middleware('throttle:roktodesk-report')
            ->name('store');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/approvals', [DashboardController::class, 'approvals'])->name('approvals');
        Route::post('/users/{user}/approve', [DashboardController::class, 'approveUser'])->name('users.approve');
        Route::post('/users/{user}/reject', [DashboardController::class, 'rejectUser'])->name('users.reject');
        Route::post('/requests/{bloodRequest}/approve', [DashboardController::class, 'approveRequest'])->name('requests.approve');

        Route::get('/users', [AdminController::class, 'users'])->name('users.index');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::patch('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::get('/users/export', [AdminController::class, 'exportUsers'])->name('users.export');
        Route::get('/users/template', [AdminController::class, 'downloadTemplate'])->name('users.template');
        Route::post('/users/import', [AdminController::class, 'importUsers'])->name('users.import');

        Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
        Route::put('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');
        Route::post('/reports/{abuseReport}/resolve', [AbuseReportController::class, 'resolve'])->name('reports.resolve');

        Route::get('/audit', [DashboardController::class, 'auditLog'])->name('audit');
        Route::get('/backup', [BackupController::class, 'export'])->middleware('throttle:2,1')->name('backup');
    });

    Route::post('/donors/{donor}/donations', [DashboardController::class, 'recordDonation'])
        ->middleware('role:coordinator,admin')
        ->name('donations.store');
});
