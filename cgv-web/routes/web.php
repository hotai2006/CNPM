<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\PayosController;
use Illuminate\Support\Facades\Route;

// Ngữ cảnh chuyển nhanh portal / rạp / thành phố
Route::post('/portal/switch', [AuthController::class, 'switchContext'])->name('portal.switch');

// 01 KHÁCH HÀNG - Xác thực
Route::prefix('auth')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('auth.login');
    Route::post('/login', [AuthController::class, 'login'])->name('auth.login.post');
    Route::get('/logout', [AuthController::class, 'logout'])->name('auth.logout');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('auth.register');
    Route::post('/register', [AuthController::class, 'register'])->name('auth.register.post');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('auth.forgot');
    Route::post('/forgot-password', [AuthController::class, 'resetPassword'])->name('auth.forgot.post');
});

// 01 KHÁCH HÀNG - Đặt vé & Hội viên
Route::get('/', [CustomerController::class, 'explore'])->name('home');
Route::get('/movie/{id}', [CustomerController::class, 'movieDetail'])->name('movie.detail');
Route::get('/booking/{showtimeId}/seats', [CustomerController::class, 'seats'])->name('booking.seats');
Route::post('/booking/draft', [CustomerController::class, 'saveDraft'])->name('booking.draft');
Route::get('/booking/{showtimeId}/payment', [CustomerController::class, 'payment'])->name('booking.payment');
Route::post('/booking/{showtimeId}/complete', [CustomerController::class, 'completePayment'])->name('booking.complete');

// Cổng thanh toán VietQR qua payOS
Route::prefix('payos')->group(function () {
    Route::post('/create', [PayosController::class, 'createPaymentLink'])->name('payos.create');
    Route::get('/status/{orderCode}', [PayosController::class, 'status'])->name('payos.status');
    Route::get('/return', [PayosController::class, 'handleReturn'])->name('payos.return');
    Route::get('/cancel', [PayosController::class, 'handleCancel'])->name('payos.cancel');
    Route::post('/webhook', [PayosController::class, 'webhook'])->name('payos.webhook');
});
Route::get('/tickets', [CustomerController::class, 'tickets'])->name('tickets.index');
Route::post('/tickets/profile', [CustomerController::class, 'updateProfile'])->name('tickets.profile');
Route::get('/promotions', [CustomerController::class, 'promotions'])->name('promotions.index');
Route::post('/promotions/redeem', [CustomerController::class, 'redeemPoints'])->name('promotions.redeem');
Route::post('/promotions/{voucherId}/toggle', [CustomerController::class, 'toggleVoucher'])->name('promotions.toggle');

// 02 VẬN HÀNH RẠP
Route::prefix('ops')->group(function () {
    Route::get('/', [OperationsController::class, 'overview'])->name('ops.overview');
    Route::get('/pos', [OperationsController::class, 'pos'])->name('ops.pos');
    Route::post('/pos', [OperationsController::class, 'submitPos'])->name('ops.pos.post');
    Route::get('/concessions', [OperationsController::class, 'concessions'])->name('ops.concessions');
    Route::post('/concessions', [OperationsController::class, 'submitConcessions'])->name('ops.concessions.post');
    Route::get('/refund', [OperationsController::class, 'refund'])->name('ops.refund');
    Route::post('/refund', [OperationsController::class, 'submitRefund'])->name('ops.refund.post');
    Route::get('/shift', [OperationsController::class, 'shift'])->name('ops.shift');
    Route::post('/shift', [OperationsController::class, 'submitShift'])->name('ops.shift.post');
    Route::get('/checkin', [OperationsController::class, 'checkin'])->name('ops.checkin');
    Route::post('/checkin', [OperationsController::class, 'submitCheckin'])->name('ops.checkin.post');
});

// 03 QUẢN TRỊ & BÁO CÁO
Route::prefix('admin')->group(function () {
    Route::get('/movies', [AdminController::class, 'movies'])->name('admin.movies');
    Route::post('/movies', [AdminController::class, 'submitMovies'])->name('admin.movies.post');
    Route::get('/rooms', [AdminController::class, 'rooms'])->name('admin.rooms');
    Route::post('/rooms', [AdminController::class, 'submitRooms'])->name('admin.rooms.post');
    Route::get('/pricing', [AdminController::class, 'pricing'])->name('admin.pricing');
    Route::post('/pricing', [AdminController::class, 'submitPricing'])->name('admin.pricing.post');
    Route::get('/people', [AdminController::class, 'people'])->name('admin.people');
    Route::post('/people', [AdminController::class, 'submitPeople'])->name('admin.people.post');
    Route::get('/reports', [AdminController::class, 'reports'])->name('admin.reports');
    Route::post('/reports/approve', [AdminController::class, 'approveReport'])->name('admin.reports.approve');
    Route::post('/reports/refund', [AdminController::class, 'refundOrder'])->name('admin.reports.refund');
    Route::get('/reports/export-csv', [AdminController::class, 'exportCsv'])->name('admin.reports.export');
    Route::get('/settings', [AdminController::class, 'settings'])->name('admin.settings');
    Route::post('/settings', [AdminController::class, 'submitSettings'])->name('admin.settings.post');
    Route::get('/notifications', [AdminController::class, 'notifications'])->name('admin.notifications');
});

Route::fallback(fn () => redirect()->route('home'));
