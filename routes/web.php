<?php

use App\Http\Controllers\Customer\BookingController;
use App\Http\Controllers\Customer\LoyaltyController;
use App\Http\Controllers\Customer\StorefrontController;
use App\Http\Controllers\Customer\TrackController;
use App\Http\Controllers\Owner\AuthController;
use App\Http\Controllers\Owner\ExportController;
use App\Http\Controllers\Owner\ReceiptController;
use App\Livewire\Owner\BookingDetail;
use App\Livewire\Owner\BookingsIndex;
use App\Livewire\Owner\CalendarManager;
use App\Livewire\Owner\CustomersDirectory;
use App\Livewire\Owner\Dashboard;
use App\Livewire\Owner\InventoryManager;
use App\Livewire\Owner\LoyaltyScanner;
use App\Livewire\Owner\PackagesManager;
use App\Livewire\Owner\PaymentsExpenses;
use App\Livewire\Owner\ReportsCenter;
use App\Livewire\Owner\SettingsManager;
use Illuminate\Support\Facades\Route;

// =========================================================================
// Customer Storefront Routes
// =========================================================================
Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/packages', [StorefrontController::class, 'packages'])->name('packages');
Route::get('/packages/{package}', [StorefrontController::class, 'packageDetails'])->name('packages.show');
Route::get('/gallery', [StorefrontController::class, 'gallery'])->name('gallery');
Route::get('/about', [StorefrontController::class, 'about'])->name('about');
Route::get('/contact', [StorefrontController::class, 'contact'])->name('contact');
Route::post('/contact/custom-quote', [StorefrontController::class, 'submitCustomQuote'])->name('contact.quote');

Route::get('/book', [BookingController::class, 'show'])->name('book');
Route::get('/api/availability', [BookingController::class, 'availability'])->name('api.availability');
Route::post('/api/bookings', [BookingController::class, 'store'])->name('api.bookings.store');

Route::get('/track', [TrackController::class, 'show'])->name('track');
Route::post('/track/upload-receipt', [TrackController::class, 'uploadReceipt'])->name('track.upload-receipt');
Route::post('/track/email-receipt', [TrackController::class, 'emailReceipt'])->name('track.email-receipt');

Route::get('/loyalty', [LoyaltyController::class, 'show'])->name('loyalty');
Route::get('/api/loyalty/card', [LoyaltyController::class, 'publicCard'])->name('api.loyalty.card');
Route::post('/api/loyalty/enroll', [LoyaltyController::class, 'enroll'])->name('api.loyalty.enroll');

// =========================================================================
// Single-Owner Auth Routes
// =========================================================================
Route::prefix('owner')->name('owner.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.post');
        Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
        Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
        Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
    });

    Route::middleware('auth')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('/', fn () => redirect()->route('owner.dashboard'));
        Route::get('/dashboard', Dashboard::class)->name('dashboard');
        Route::get('/bookings', BookingsIndex::class)->name('bookings');
        Route::get('/bookings/{booking}', BookingDetail::class)->name('bookings.show');
        Route::get('/calendar', CalendarManager::class)->name('calendar');
        Route::get('/inventory', InventoryManager::class)->name('inventory');
        Route::get('/packages', PackagesManager::class)->name('packages');
        Route::get('/customers', CustomersDirectory::class)->name('customers');
        Route::get('/loyalty', LoyaltyScanner::class)->name('loyalty');
        Route::get('/payments', PaymentsExpenses::class)->name('payments');
        Route::get('/reports', ReportsCenter::class)->name('reports');
        Route::get('/settings', SettingsManager::class)->name('settings');

        // Private authenticated receipt image streaming & CSV exports
        Route::get('/receipts/{proof}', [ReceiptController::class, 'show'])->name('receipts.show');
        Route::get('/exports/csv', [ExportController::class, 'csv'])->name('exports.csv');
    });
});
