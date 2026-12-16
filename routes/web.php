<?php

use App\Http\Controllers\Desk\BillingController;
use App\Http\Controllers\Desk\BookingController;
use App\Http\Controllers\Desk\CommunityController;
use App\Http\Controllers\Desk\CourtSessionController;
use App\Http\Controllers\Desk\InboxController;
use App\Http\Controllers\Desk\MasterDataController;
use App\Http\Controllers\Desk\OnlineOrderController;
use App\Http\Controllers\Desk\PackageController;
use App\Http\Controllers\Desk\ProofController;
use App\Http\Controllers\Desk\RecurringController;
use App\Http\Controllers\Desk\ReferenceController;
use App\Http\Controllers\Desk\ReminderController;
use App\Http\Controllers\Desk\ReportController;
use App\Http\Controllers\Desk\ScheduleController;
use App\Http\Controllers\Desk\SessionController;
use App\Http\Controllers\Desk\ShiftController;
use App\Http\Controllers\Dev\ComponentGalleryController;
use App\Http\Controllers\Dev\ScreenPrototypeController;
use App\Http\Controllers\OnlineBookingController;
use App\Http\Controllers\TvController;
use App\Http\Middleware\EnsureLocalEnvironment;
use App\Http\Middleware\LogDeskActivity;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// Aplikasi (public/app) dibuka di alamat utama, tanpa "/app/" di bilah alamat. Halaman dan asetnya memakai path relatif,
// jadi alamat seperti /app.js atau /img/logo.png dilayani dari public/app. Di server asli lebih baik diatur di web server.
$appFile = function (string $path = 'index.html') {
    $root = realpath(public_path('app'));
    $file = realpath($root.'/'.$path);
    $types = ['html' => 'text/html; charset=UTF-8', 'css' => 'text/css', 'js' => 'text/javascript', 'json' => 'application/json',
        'webmanifest' => 'application/manifest+json', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'svg' => 'image/svg+xml',
        'woff2' => 'font/woff2', 'wasm' => 'application/wasm', 'gz' => 'application/gzip'];
    $type = $types[strtolower(pathinfo((string) $file, PATHINFO_EXTENSION))] ?? null;
    abort_unless($file && $type && str_starts_with($file, $root.DIRECTORY_SEPARATOR) && is_file($file), 404);

    return response()->file($file, ['Content-Type' => $type, 'Cache-Control' => 'no-cache']);
};
$stateless = [EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class];
Route::get('/', fn () => $appFile())->withoutMiddleware($stateless)->name('home');

/*
 * API aplikasi v6 (D-047/D-048): sesi dan CSRF bawaan web, otorisasi di server.
 * Data master tanpa sesi staf hanya mengembalikan bagian publik.
 */
Route::prefix('api')->name('desk.')->group(function () {
    Route::get('desk/session', [SessionController::class, 'show'])->name('session.show');
    Route::post('desk/session', [SessionController::class, 'store'])->name('session.store');
    Route::delete('desk/session', [SessionController::class, 'destroy'])->name('session.destroy');
    Route::get('ref/{table}', [ReferenceController::class, 'show'])->name('ref');
    Route::get('staff-contacts', [ReferenceController::class, 'contacts'])->middleware('desk')->name('contacts');
    Route::get('public-board', [ScheduleController::class, 'public'])->name('board.public');

    Route::middleware(['desk', LogDeskActivity::class])->group(function () {
        Route::get('snapshot', [ScheduleController::class, 'snapshot'])->name('snapshot');
        Route::post('reminders', [ReminderController::class, 'store'])->name('reminders.store');
        Route::post('bookings/{booking}/settle-ayo', [BillingController::class, 'settleAyo'])->name('bookings.settle-ayo');
        Route::post('quote', [BookingController::class, 'quote'])->name('quote');
        Route::post('bookings', [BookingController::class, 'store'])->name('bookings.store');
        Route::post('customers/quick', [BookingController::class, 'quickCustomers'])->name('customers.quick');
        Route::put('customers/{customer}', [CourtSessionController::class, 'customer'])->name('customers.update');
        Route::put('court-sessions/{session}', [CourtSessionController::class, 'update'])->name('court-sessions.update');
        Route::patch('court-sessions/{session}', [CourtSessionController::class, 'patch'])->name('court-sessions.patch');
        Route::delete('court-sessions', [CourtSessionController::class, 'destroy'])->name('court-sessions.destroy');
    });

    Route::middleware(['desk:full', LogDeskActivity::class])->group(function () {
        Route::put('staff/{staffId}/phone', [MasterDataController::class, 'staffPhone'])->name('staff.phone');
        Route::get('inbox', [InboxController::class, 'index'])->name('inbox.index');
        Route::delete('inbox/{id}', [InboxController::class, 'destroy'])->name('inbox.destroy');
        Route::get('inbox-key', [InboxController::class, 'show'])->name('inbox.key');
        Route::post('inbox-key', [InboxController::class, 'renew'])->name('inbox.renew');
        Route::get('online-orders', [OnlineOrderController::class, 'index'])->name('online-orders.index');
        Route::post('online-orders/{order}/approve', [OnlineOrderController::class, 'approve'])->name('online-orders.approve');
        Route::post('online-orders/{order}/reject', [OnlineOrderController::class, 'reject'])->name('online-orders.reject');
        Route::post('bookings/{booking}/invoice', [BillingController::class, 'forBooking'])->name('bookings.invoice');
        Route::post('invoices', [BillingController::class, 'store'])->name('invoices.store');
        Route::patch('invoices/{invoice}', [BillingController::class, 'patch'])->name('invoices.patch');
        Route::post('invoices/{invoice}/items', [BillingController::class, 'addItems'])->name('invoices.items.store');
        Route::delete('invoices/{invoice}/items', [BillingController::class, 'removeItem'])->name('invoices.items.destroy');
        Route::post('invoices/{invoice}/payments', [BillingController::class, 'pay'])->name('invoices.payments.store');
        Route::patch('payments/{payment}', [BillingController::class, 'payer'])->name('payments.patch');
        Route::post('recurring-rules', [RecurringController::class, 'store'])->name('recurring.store');
        Route::post('recurring-rules/{rule}/actions', [RecurringController::class, 'action'])->name('recurring.action');
        Route::put('shifts', [ShiftController::class, 'set'])->name('shifts.set');
        Route::post('shifts/copy-week', [ShiftController::class, 'copy'])->name('shifts.copy');
        Route::post('shifts/assign', [ShiftController::class, 'assign'])->name('shifts.assign');
        Route::get('reports/income', [ReportController::class, 'income'])->name('reports.income');
        Route::get('reports/coaching', [ReportController::class, 'coaching'])->name('reports.coaching');
        Route::get('reports/ballboy', [ReportController::class, 'ballboy'])->name('reports.ballboy');
        Route::post('customers/{customer}/packages', [PackageController::class, 'store'])->name('packages.store');
        Route::post('enrollments', [BillingController::class, 'enroll'])->name('enrollments.store');
        Route::post('proofs', [ProofController::class, 'store'])->name('proofs.store');
        Route::get('proofs/{path}', [ProofController::class, 'show'])->where('path', '.*')->name('proofs.show');
        Route::get('community', CommunityController::class)->name('community');
        Route::put('settings', [MasterDataController::class, 'settings'])->name('settings.update');
        Route::put('templates/{key}', [MasterDataController::class, 'template'])->name('templates.update');
        Route::post('court-rates', [MasterDataController::class, 'courtRates'])->name('court-rates.store');
    });
});

// Kiriman Pintasan iPhone: tanpa sesi atau cookie, hanya kunci rahasia (lihat InboxController).
Route::post('api/inbox', [InboxController::class, 'receive'])
    ->middleware('throttle:20,1')
    ->withoutMiddleware($stateless)
    ->name('inbox.receive');

// Booking online pelanggan (D-052): publik, dibatasi per IP; POST tetap memakai CSRF.
Route::prefix('api/online')->name('online.')->group(function () {
    Route::get('options', [OnlineBookingController::class, 'options'])->middleware('throttle:60,1,online-read')->name('options');
    Route::get('slots', [OnlineBookingController::class, 'slots'])->middleware('throttle:60,1,online-slots')->name('slots');
    Route::post('orders', [OnlineBookingController::class, 'store'])->middleware('throttle:10,1,online-order')->name('orders.store');
    Route::get('orders/{token}', [OnlineBookingController::class, 'show'])->middleware('throttle:60,1,online-show')->name('orders.show');
    Route::post('status', [OnlineBookingController::class, 'lookup'])->middleware('throttle:10,1,online-status')->name('status');
});
Route::post('api/online/midtrans', [OnlineBookingController::class, 'midtrans'])
    ->middleware('throttle:60,1,midtrans')
    ->withoutMiddleware($stateless)
    ->name('online.midtrans');

// Layar TV lobi: tautan rahasia, hanya baca, tanpa sesi atau cookie (SR-06a).
Route::get('tv/{token}', TvController::class)
    ->middleware('throttle:30,1')
    ->withoutMiddleware([
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
    ])
    ->name('tv');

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
        Route::view('/', 'dev.index')->name('index');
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

// Aset aplikasi yang diminta dari alamat utama (lihat route 'home'). Selain berkas di public/app tetap 404.
Route::fallback(fn () => $appFile(request()->path()))->withoutMiddleware($stateless);
