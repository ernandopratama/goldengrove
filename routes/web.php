<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\MasterDataController;
use App\Http\Controllers\Admin\PlayerController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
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

// M01: login staf (SR-01, SR-03, SR-12). Akun pelanggan menyusul di Fase 6a.
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->name('login.store');
});
Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
    Route::view('app', 'app.home')->name('app.home');

    // M02: pengguna staf (dinonaktifkan, tidak dihapus).
    Route::middleware('can:user.manage')->prefix('app/admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
    });

    // M05: pemain, hanya `player.manage`.
    Route::middleware('can:player.manage')->prefix('app/players')->name('admin.players.')->group(function () {
        Route::get('/', [PlayerController::class, 'index'])->name('index');
        Route::get('create', [PlayerController::class, 'create'])->name('create');
        Route::post('/', [PlayerController::class, 'store'])->name('store');
        Route::get('{player}/edit', [PlayerController::class, 'edit'])->name('edit');
        Route::put('{player}', [PlayerController::class, 'update'])->name('update');
    });

    // M12: log aktivitas (hanya baca), `activity-log.view`.
    Route::get('app/admin/activity', [ActivityLogController::class, 'index'])->middleware('can:activity-log.view')->name('admin.activity.index');

    // M13: pengaturan umum, hanya `settings.manage`.
    Route::middleware('can:settings.manage')->group(function () {
        Route::get('app/admin/settings', [SettingsController::class, 'edit'])->name('admin.settings.edit');
        Route::put('app/admin/settings', [SettingsController::class, 'update'])->name('admin.settings.update');
    });

    // M03: master data generik, hanya `master.manage`.
    Route::middleware('can:master.manage')->prefix('app/admin/master')->name('admin.master.')->group(function () {
        Route::get('{resource}', [MasterDataController::class, 'index'])->name('index');
        Route::get('{resource}/create', [MasterDataController::class, 'create'])->name('create');
        Route::post('{resource}', [MasterDataController::class, 'store'])->name('store');
        Route::get('{resource}/{id}/edit', [MasterDataController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('{resource}/{id}', [MasterDataController::class, 'update'])->whereNumber('id')->name('update');
    });

    // M02: role dan permission, hanya `role.manage` (SR-40).
    Route::middleware('can:role.manage')->prefix('app/admin')->name('admin.')->group(function () {
        Route::get('roles/matrix', [RoleController::class, 'matrix'])->name('roles.matrix');
        Route::resource('roles', RoleController::class)->except('show');
    });
});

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
        Route::get('screens/today/day', [ScreenPrototypeController::class, 'courtDay'])->name('screens.today.day');
        Route::get('screens/today/hour', [ScreenPrototypeController::class, 'todayHour'])->name('screens.today.hour');
        Route::get('screens/approvals', [ScreenPrototypeController::class, 'approvals'])->name('screens.approvals');
        Route::get('screens/portal', [ScreenPrototypeController::class, 'portal'])->name('screens.portal');
        Route::get('screens/portal/slots', [ScreenPrototypeController::class, 'portalSlots'])->name('screens.portal.slots');
        Route::get('screens/portal/ubah/{code}', [ScreenPrototypeController::class, 'portalReschedule'])->where('code', '[A-Z0-9]{8}')->name('screens.portal.reschedule');
        Route::get('screens/portal/masuk', [ScreenPrototypeController::class, 'portalLogin'])->name('screens.portal.login');
        Route::get('screens/portal/daftar', [ScreenPrototypeController::class, 'portalRegister'])->name('screens.portal.register');
        Route::get('screens/portal/book', [ScreenPrototypeController::class, 'portalBook'])->name('screens.portal.book');
        Route::get('screens/portal/tiket/{code}', [ScreenPrototypeController::class, 'portalTicket'])->where('code', '[A-Z0-9]{8}')->name('screens.portal.ticket');
        Route::get('screens/portal/invoice/{code}', [ScreenPrototypeController::class, 'portalInvoice'])->where('code', '[A-Z0-9]{8}')->name('screens.portal.invoice');
        Route::get('screens/tv', [ScreenPrototypeController::class, 'tv'])->name('screens.tv');
        Route::get('screens/bookings', [ScreenPrototypeController::class, 'bookings'])->name('screens.bookings');
        Route::get('screens/bookings/{code}', [ScreenPrototypeController::class, 'bookingShow'])->where('code', '[A-Z0-9]{8}')->name('screens.bookings.show');
        Route::get('screens/bookings/{code}/invoice', [ScreenPrototypeController::class, 'invoice'])->where('code', '[A-Z0-9]{8}')->name('screens.bookings.invoice');
    });
