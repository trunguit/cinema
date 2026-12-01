<?php

use App\Http\Controllers\Backend\AccountController;
use App\Http\Controllers\Backend\AdminSessionController;
use App\Http\Controllers\Backend\CategoryController;
use App\Http\Controllers\Backend\DashboardController;
use App\Http\Controllers\Backend\FilemanagerController;
use App\Http\Controllers\Backend\LanguageController;
use App\Http\Controllers\Backend\NewsController;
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
// make:admin:routes (do not remove this line)

/*
|--------------------------------------------------------------------------
| Frontend
|--------------------------------------------------------------------------
|
| `/` is the main language, `/{locale}` the other languages that are enabled
| on the frontend. Keep this group last so `/{locale}` never hides a route.
|
*/

Route::middleware('frontend.locale')->group(function (): void {
    Route::view('/', 'home')->name('home');
    Route::view('/{locale}', 'home')->where('locale', '[a-z]{2,3}(?:-[a-z0-9]{2,8})?')->name('home.locale');
});
