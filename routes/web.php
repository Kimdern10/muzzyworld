<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\RoomController;
use Illuminate\Support\Facades\Route;

// Public website
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('rooms', [RoomController::class, 'index'])->name('rooms.index');
Route::get('rooms/{roomType}', [RoomController::class, 'show'])->name('rooms.show');
Route::get('facilities', [PageController::class, 'facilities'])->name('facilities');
Route::get('gallery', [PageController::class, 'gallery'])->name('gallery');
Route::get('events', [PageController::class, 'events'])->name('events');
Route::get('contact', [PageController::class, 'contact'])->name('contact');
Route::get('privacy-policy', [PageController::class, 'privacy'])->name('privacy');
Route::get('sitemap.xml', [PageController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [PageController::class, 'robots'])->name('robots');

// Guest bookings
Route::view('manage-booking', 'booking.manage')->name('booking.manage');
Route::middleware('signed')->group(function () {
    Route::get('booking/{booking}', [BookingController::class, 'show'])->name('booking.show');
    Route::get('booking/{booking}/pdf', [BookingController::class, 'pdf'])->name('booking.pdf');
    Route::post('booking/{booking}/cancel', [BookingController::class, 'cancel'])->middleware('throttle:10,1')->name('booking.cancel');
});

// Hotel admin
Route::redirect('dashboard', 'admin')->name('dashboard');

Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::livewire('/', 'pages::admin.dashboard')->name('dashboard');
    Route::livewire('bookings', 'pages::admin.bookings')->name('bookings');
    Route::livewire('bookings/{booking}', 'pages::admin.booking')->name('bookings.show');
    Route::livewire('calendar', 'pages::admin.calendar')->name('calendar');
    Route::livewire('enquiries', 'pages::admin.enquiries')->name('enquiries');

    // Managers only: rooms, prices, website content, settings and staff logins.
    Route::middleware('manager')->group(function () {
        Route::livewire('rooms', 'pages::admin.room-types')->name('room-types');
        Route::livewire('rooms/{roomType:id}', 'pages::admin.room-type')->name('room-types.edit');
        Route::livewire('seasonal-rates', 'pages::admin.rates')->name('rates');
        Route::livewire('facilities', 'pages::admin.facilities')->name('facilities');
        Route::livewire('gallery', 'pages::admin.gallery')->name('gallery');
        Route::livewire('testimonials', 'pages::admin.testimonials')->name('testimonials');
        Route::livewire('faqs', 'pages::admin.faqs')->name('faqs');
        Route::livewire('settings', 'pages::admin.settings')->name('settings');
        Route::livewire('staff', 'pages::admin.staff')->name('staff');
    });
});

require __DIR__.'/settings.php';
