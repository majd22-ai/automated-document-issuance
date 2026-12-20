<?php

use App\Http\Controllers\PostalAuthController;
use App\Http\Controllers\PostalCollectionController;
use App\Http\Controllers\PostalNetworkController;
use App\Http\Middleware\AuthenticatePostalCollector;
use App\Http\Middleware\EnsurePostalNetworkEnabled;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsurePostalNetworkEnabled::class)->group(function () {
    Route::get('/postal/login', [PostalAuthController::class, 'loginForm'])->name('postal.login');
    Route::post('/postal/login', [PostalAuthController::class, 'login'])->middleware('throttle:postal-login')->name('postal.login.store');
    Route::middleware(AuthenticatePostalCollector::class)->group(function () {
        Route::get('/postal', [PostalAuthController::class, 'home'])->name('postal.home');
        Route::get('/postal/collections', [PostalCollectionController::class, 'show'])->middleware('throttle:30,1')->name('postal.collections.show');
        Route::post('/postal/collections', [PostalCollectionController::class, 'collect'])->middleware('throttle:20,1')->name('postal.collections.store');
        Route::post('/postal/logout', [PostalAuthController::class, 'logout'])->name('postal.logout');
    });
    Route::middleware(['auth:web', 'role:admin'])->prefix('admin/postal-network')->name('admin.postal-network.')->group(function () {
        Route::get('/', [PostalNetworkController::class, 'index'])->name('index');
        Route::post('/offices', [PostalNetworkController::class, 'saveOffice'])->middleware('throttle:30,1')->name('offices.store');
        Route::patch('/offices/{officeId}', [PostalNetworkController::class, 'saveOffice'])->whereNumber('officeId')->middleware('throttle:30,1')->name('offices.update');
        Route::post('/collectors', [PostalNetworkController::class, 'saveCollector'])->middleware('throttle:30,1')->name('collectors.store');
        Route::patch('/collectors/{collectorId}', [PostalNetworkController::class, 'saveCollector'])->whereNumber('collectorId')->middleware('throttle:30,1')->name('collectors.update');
    });
});
