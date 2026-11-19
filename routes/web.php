<?php

use App\Http\Controllers\Dev\ComponentGalleryController;
use App\Http\Controllers\Dev\ScreenPrototypeController;
use App\Http\Middleware\EnsureLocalEnvironment;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// Lokal: daftar prototipe UI. Di luar lokal tetap halaman bawaan sampai halaman publik (D-040) dibangun.
Route::get('/', fn () => view(app()->isLocal() ? 'dev.index' : 'welcome'))->name('home');

/*
 * Halaman internal (D-041): galeri komponen dan prototipe layar Tahap C dengan data fixture palsu.
 * Hanya APP_ENV=local, hanya GET, tanpa session/cookie, tidak menyimpan apa pun.
 * Layar ini bukan modul fitur: modul M03/M04/M07 tetap PLANNED sampai gate OQ-nya selesai.
 */
Route::prefix('dev')
    ->middleware(EnsureLocalEnvironment::class)
    ->withoutMiddleware([
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
    ])
    ->name('dev.')
    ->group(function () {
        Route::get('components', ComponentGalleryController::class)->name('components');
        Route::get('screens/schedule', [ScreenPrototypeController::class, 'schedule'])->name('screens.schedule');
        Route::get('screens/booking/create', [ScreenPrototypeController::class, 'bookingCreate'])->name('screens.booking.create');
        Route::get('screens/today', [ScreenPrototypeController::class, 'today'])->name('screens.today');
        Route::get('screens/approvals', [ScreenPrototypeController::class, 'approvals'])->name('screens.approvals');
        Route::get('screens/portal', [ScreenPrototypeController::class, 'portal'])->name('screens.portal');
        Route::get('screens/portal/slots', [ScreenPrototypeController::class, 'portalSlots'])->name('screens.portal.slots');
        Route::get('screens/portal/book', [ScreenPrototypeController::class, 'portalBook'])->name('screens.portal.book');
        Route::get('screens/tv', [ScreenPrototypeController::class, 'tv'])->name('screens.tv');
        Route::get('screens/bookings', [ScreenPrototypeController::class, 'bookings'])->name('screens.bookings');
        Route::get('screens/bookings/{code}', [ScreenPrototypeController::class, 'bookingShow'])->where('code', '[A-Z0-9]{8}')->name('screens.bookings.show');
        Route::get('screens/bookings/{code}/invoice', [ScreenPrototypeController::class, 'invoice'])->where('code', '[A-Z0-9]{8}')->name('screens.bookings.invoice');
    });
