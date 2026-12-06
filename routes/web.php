<?php

use App\Http\Controllers\Backend\AccountController;
use App\Http\Controllers\Backend\AdminSessionController;
use App\Http\Controllers\Backend\BannerController;
use App\Http\Controllers\Backend\BookingController as AdminBookingController;
use App\Http\Controllers\Backend\CategoryController;
use App\Http\Controllers\Backend\CinemaController;
use App\Http\Controllers\Backend\DashboardController;
use App\Http\Controllers\Backend\FilemanagerController;
use App\Http\Controllers\Backend\HomeController;
use App\Http\Controllers\Backend\LanguageController;
use App\Http\Controllers\Backend\MovieController;
use App\Http\Controllers\Backend\NewsController;
use App\Http\Controllers\Backend\ProductController;
use App\Http\Controllers\Backend\RoomController;
use App\Http\Controllers\Backend\SeatController;
use App\Http\Controllers\Backend\SeatTypeController;
use App\Http\Controllers\Backend\ShowtimeController;
use App\Http\Controllers\Backend\TicketPriceController;
use App\Http\Controllers\Frontend\BookingController;
use App\Http\Controllers\Frontend\PageController;
use App\Http\Controllers\Frontend\SepayWebhookController;
use App\Http\Controllers\Frontend\ShowtimeController as FrontendShowtimeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
*/

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'can:manage-media'])->name('dashboard');

Route::middleware('guest')->group(function (): void {
    Route::view('/admin/login', 'backend.auth.login')->name('login');
    Route::post('/admin/login', [AdminSessionController::class, 'store'])->name('login.store');
});

Route::post('/admin/logout', [AdminSessionController::class, 'destroy'])
    ->middleware('auth')->name('logout');

Route::prefix('admin/accounts')->middleware(['auth', 'can:manage-accounts'])
    ->controller(AccountController::class)->group(function (): void {
        Route::get('/', 'index')->name('accountsIndex');
        Route::get('/create', 'create')->name('accountsCreate');
        Route::post('/', 'store')->name('accountsStore');
        Route::get('/{account}/edit', 'edit')->whereNumber('account')->name('accountsEdit');
        Route::put('/{account}', 'update')->whereNumber('account')->name('accountsUpdate');
        Route::patch('/{account}/status', 'updateStatus')->whereNumber('account')->name('accountsUpdateStatus');
        Route::delete('/{account}', 'destroy')->whereNumber('account')->name('accountsDestroy');
    });

Route::prefix('admin/filemanager')->middleware(['auth', 'can:manage-media'])
    ->controller(FilemanagerController::class)->group(function (): void {
        Route::get('/', 'index')->name('filemanagerIndex');
        Route::post('/images', 'upload')->name('filemanagerUpload');
        Route::post('/folders', 'createFolder')->name('filemanagerCreateFolder');
        Route::patch('/folders', 'renameFolder')->name('filemanagerRenameFolder');
        Route::delete('/folders', 'deleteFolder')->name('filemanagerDeleteFolder');
        Route::patch('/images', 'renameFile')->name('filemanagerRenameFile');
        Route::delete('/images', 'deleteFile')->name('filemanagerDeleteFile');
        Route::post('/images/crop', 'cropImage')->name('filemanagerCropImage');
        Route::delete('/selection', 'deleteSelection')->name('filemanagerDeleteSelection');
    });

Route::adminResource('categories', CategoryController::class);
Route::adminResource('news', NewsController::class);
Route::adminResource('languages', LanguageController::class, only: ['index', 'create', 'store', 'edit', 'update', 'settings', 'reorder', 'destroy']);
Route::adminResource('cinemas', CinemaController::class, 'cinemas');
Route::adminResource('rooms', RoomController::class, 'rooms');
Route::adminResource('seat-types', SeatTypeController::class, 'seat_types');
Route::controller(SeatController::class)
    ->prefix('admin/rooms/{room}/seats')
    ->middleware('can:module,"rooms"')
    ->group(function (): void {
        Route::get('/', 'index')->name('seatsIndex');
        Route::put('/', 'update')->name('seatsUpdate');
    });
Route::adminResource('products', ProductController::class, 'products');
Route::adminResource('movies', MovieController::class, 'movies');
Route::prefix('admin/bookings')->middleware(['auth', 'can:module,"bookings"'])
    ->controller(AdminBookingController::class)->group(function (): void {
        Route::get('/', 'index')->name('bookingsIndex');
        Route::get('/sepay', 'transactions')->name('bookingsTransactions');
        Route::get('/{booking}', 'show')->whereNumber('booking')->name('bookingsShow');
        Route::patch('/{booking}/check-in', 'checkIn')->whereNumber('booking')->name('bookingsCheckIn');
    });
Route::prefix('admin/showtimes')->middleware(['auth', 'can:module,"showtimes"'])
    ->controller(ShowtimeController::class)->group(function (): void {
        Route::get('/', 'index')->name('showtimesIndex');
        Route::get('/create', 'create')->name('showtimesCreate');
        Route::post('/', 'store')->name('showtimesStore');
        Route::get('/bulk', 'bulkCreate')->name('showtimesBulkCreate');
        Route::post('/bulk', 'bulkStore')->name('showtimesBulkStore');
        Route::get('/copy', 'copyCreate')->name('showtimesCopyCreate');
        Route::post('/copy', 'copyStore')->name('showtimesCopyStore');
        Route::get('/{showtime}/edit', 'edit')->whereNumber('showtime')->name('showtimesEdit');
        Route::put('/{showtime}', 'update')->whereNumber('showtime')->name('showtimesUpdate');
        Route::patch('/{showtime}/status', 'updateStatus')->whereNumber('showtime')->name('showtimesUpdateStatus');
        Route::delete('/{showtime}', 'destroy')->whereNumber('showtime')->name('showtimesDestroy');
    });
Route::prefix('admin/ticket-prices')->middleware(['auth', 'can:module,"ticket_prices"'])
    ->controller(TicketPriceController::class)->group(function (): void {
        Route::get('/', 'index')->name('ticketPricesIndex');
        Route::put('/', 'update')->name('ticketPricesUpdate');
    });
Route::adminResource('homes', HomeController::class, 'homes', only: ['index', 'reorder', 'edit', 'update', 'settings']);
Route::adminResource('banners', BannerController::class, 'banners');
// make:admin:routes (do not remove this line)

/*
|--------------------------------------------------------------------------
| Frontend
|--------------------------------------------------------------------------
|
| No language prefix: `/` is the home page in the main language, every other
| page is addressed by its slug (`/tin-tuc.html`, `/tin-tuc/bai-viet.html`) and
| takes the language of that slug. Keep this group last.
|
*/

Route::controller(BookingController::class)->where(['code' => '[a-z0-9]{10}'])->group(function (): void {
    Route::get('/dat-ve/{code}', 'seats')->name('booking.seats');
    Route::post('/dat-ve/{code}', 'hold')->middleware('throttle:20,1')->name('booking.hold');
    Route::get('/bap-nuoc/{code}', 'products')->name('booking.products');
    Route::post('/bap-nuoc/{code}', 'saveProducts')->name('booking.products.save');
    Route::get('/thanh-toan/{code}', 'checkout')->name('booking.checkout');
    Route::post('/thanh-toan/{code}', 'saveContact')->name('booking.contact');
    Route::get('/thanh-toan/{code}/trang-thai', 'status')->name('booking.status');
    Route::post('/thanh-toan/{code}/huy', 'cancel')->name('booking.cancel');
});
Route::post('/sepay/webhook', SepayWebhookController::class)->middleware('throttle:120,1')->name('sepay.webhook');
Route::get('/lich-chieu/phim/{movie}', [FrontendShowtimeController::class, 'forMovie'])->whereNumber('movie')->name('showtimes.movie');

Route::controller(PageController::class)->group(function (): void {
    Route::get('/', 'home')->name('home');
    Route::get('/{slug}.html', 'category')->where('slug', '[a-z0-9-]+')->name('page');
    Route::get('/{category}/{slug}.html', 'detail')->where(['category' => '[a-z0-9-]+', 'slug' => '[a-z0-9-]+'])->name('page.detail');
    Route::get('/{locale}', 'legacyLocale')->where('locale', '[a-z]{2,3}(?:-[a-z0-9]{2,8})?')->name('home.legacy');
});
