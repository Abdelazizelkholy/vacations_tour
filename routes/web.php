<?php


use App\Http\Controllers\BookingController;
use App\Http\Controllers\BookingPageController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PastTripController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\TransferPaymentController;
use Illuminate\Support\Facades\Route;

// Home / Landing Page

Route::get('/', [HomeController::class, 'index'])->name('home');

// Language Switcher
Route::get('/lang/{locale}', [LocaleController::class, 'switch'])->name('lang.switch');

// Package Details Page
Route::get('/packages/{package:slug}', [PackageController::class, 'show'])->name('packages.show');

// Past Trip Details Page
Route::get('/past-trips/{pastTrip:slug}', [PastTripController::class, 'show'])->name('past-trips.show');

// Booking Page
Route::get('/packages/{package:slug}/book', [BookingPageController::class, 'create'])->name('bookings.create');

// Bookings Endpoint (AJAX/Fetch Submit)
Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');

// Paymob Online Payment (optional, alongside manual bank transfer)
Route::get('/bookings/{booking}/pay', [PaymentController::class, 'initiate'])->name('payments.initiate');
Route::post('/webhooks/paymob', [PaymentController::class, 'webhook'])->name('payments.webhook');
Route::get('/payments/{booking}/return', [PaymentController::class, 'return'])->name('payments.return');

// InstaPay / Bank Transfer (signed links, see Booking::transferPageUrl())
Route::get('/bookings/{booking}/transfer', [TransferPaymentController::class, 'show'])->middleware('signed')->name('bookings.payment');
Route::post('/bookings/{booking}/transfer', [TransferPaymentController::class, 'uploadReceipt'])->middleware(['signed', 'throttle:10,1'])->name('bookings.payment.receipt');
Route::get('/booking-receipts/{booking}', [TransferPaymentController::class, 'receipt'])->name('admin.bookings.receipt');

// Contact Us Routes
Route::get('/contact', [ContactController::class, 'create'])->name('contact.index');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');
