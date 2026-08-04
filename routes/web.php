<?php


use App\Http\Controllers\BookingController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PackageController;
use Illuminate\Support\Facades\Route;

// Home / Landing Page

Route::get('/', [HomeController::class, 'index'])->name('home');

// Language Switcher
Route::get('/lang/{locale}', [LocaleController::class, 'switch'])->name('lang.switch');

// Package Details Page
Route::get('/packages/{package:slug}', [PackageController::class, 'show'])->name('packages.show');

// Bookings Endpoint (AJAX/Fetch Submit)
Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');

// Contact Us Routes
Route::get('/contact', [ContactController::class, 'create'])->name('contact.index');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');
