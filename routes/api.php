<?php

use App\Http\Controllers\FarmerMobileController;
use App\Http\Controllers\FarmerMobileMessagesController;
use App\Http\Middleware\EnsureFarmerMessagingInstalled;
use App\Http\Middleware\EnsureFarmerMobileEnabled;
use App\Http\Middleware\EnsureFarmerMobileSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware(['auth:sanctum', 'account-scope'])->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('farmer-mobile')->name('farmer-mobile.')->middleware(EnsureFarmerMobileEnabled::class)->group(function () {
    Route::post('/login', [FarmerMobileController::class, 'login'])->middleware('throttle:20,1,farmer-mobile-login')->name('login');
    Route::middleware(EnsureFarmerMobileSession::class)->group(function () {
        Route::post('/logout', [FarmerMobileController::class, 'logout'])->name('logout');
        Route::get('/dashboard', [FarmerMobileController::class, 'dashboard'])->name('dashboard');
        Route::get('/profile', [FarmerMobileController::class, 'profile'])->name('profile');
        Route::middleware(EnsureFarmerMessagingInstalled::class)->group(function () {
            Route::get('/messages', [FarmerMobileMessagesController::class, 'messages'])->middleware('throttle:farmer-message-poll')->name('messages');
            Route::post('/messages', [FarmerMobileMessagesController::class, 'send'])->middleware('throttle:farmer-message-send')->name('messages.send');
            Route::post('/messages/read', [FarmerMobileMessagesController::class, 'read'])->middleware('throttle:farmer-message-poll')->name('messages.read');
            Route::get('/announcements', [FarmerMobileMessagesController::class, 'announcements'])->name('announcements');
            Route::post('/announcements/read', [FarmerMobileMessagesController::class, 'readAnnouncements'])->middleware('throttle:farmer-message-poll')->name('announcements.read');
            Route::get('/notifications', [FarmerMobileMessagesController::class, 'notifications'])->middleware('throttle:farmer-message-poll')->name('notifications');
        });
        Route::get('/{kind}', [FarmerMobileController::class, 'records'])->where('kind', 'parcels|assistance|harvests')->name('records');
    });
});
