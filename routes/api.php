<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — PPG Bekasi Barat
|--------------------------------------------------------------------------
*/

Route::middleware('auth:api')->get('/user', function (Request $request) {
    return $request->user();
});

// Push notification token
Route::middleware(['auth', 'api-session'])->group(function () {
    Route::prefix('/push-token')->name('push-token.')->group(function () {
        Route::post('/', 'PushTokenController@store')->name('store');
        Route::delete('/', 'PushTokenController@destroy')->name('destroy');
    });
});
