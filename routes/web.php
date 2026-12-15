<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RiotAccountController;
use App\Http\Controllers\SavedCredentialController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('login.store');
    Route::view('/forgot-password', 'auth.password-help')->name('password.help');
    Route::post('/forgot-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:5,1')
        ->name('password.reset');
    Route::get('/recovery-code', [AuthController::class, 'showRecoveryCode'])->name('recovery-code.show');
    Route::get('/signup', [AuthController::class, 'signup'])->name('signup');
    Route::post('/signup', [AuthController::class, 'register'])->name('signup.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::get('/riot-accounts', [RiotAccountController::class, 'index'])->name('riot.index');
    Route::post('/riot-accounts', [RiotAccountController::class, 'store'])->name('riot.store');
    Route::post('/riot-accounts/reorder', [RiotAccountController::class, 'reorder'])->name('riot.reorder');
    Route::post('/riot-accounts/{riotAccount}/refresh-rank', [RiotAccountController::class, 'refreshRank'])->name('riot.refresh-rank');
    Route::delete('/riot-accounts/{riotAccount}', [RiotAccountController::class, 'destroy'])->name('riot.destroy');
    Route::get('/saved-ids', [SavedCredentialController::class, 'index'])->name('saved-ids.index');
    Route::post('/saved-ids', [SavedCredentialController::class, 'store'])->name('saved-ids.store');
    Route::post('/saved-ids/reorder', [SavedCredentialController::class, 'reorder'])->name('saved-ids.reorder');
    Route::post('/saved-ids/{savedCredential}/reveal', [SavedCredentialController::class, 'reveal'])
        ->middleware('throttle:5,1')
        ->name('saved-ids.reveal');
    Route::get('/saved-ids/{savedCredential}/edit', [SavedCredentialController::class, 'edit'])->name('saved-ids.edit');
    Route::put('/saved-ids/{savedCredential}', [SavedCredentialController::class, 'update'])->name('saved-ids.update');
    Route::delete('/saved-ids/{savedCredential}', [SavedCredentialController::class, 'destroy'])->name('saved-ids.destroy');
    Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');
    Route::post('/admin/users/{user}/recovery-code', [AdminController::class, 'issueRecoveryCode'])
        ->middleware('throttle:10,1')
        ->name('admin.users.recovery-code');
});
