<?php

use App\Http\Controllers\Api\LicenseApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:60,1')->group(function () {
    Route::get('/health', fn () => response()->json(['ok' => true, 'version' => 'v1']));

    // Machine endpoints require a bearer API token (see docs/architecture/api.md).
    Route::middleware('api.token')->group(function () {
        Route::post('/licenses/validate', [LicenseApiController::class, 'validateKey']);
        Route::post('/licenses/activate', [LicenseApiController::class, 'activate']);
        Route::post('/licenses/deactivate', [LicenseApiController::class, 'deactivate']);
        Route::get('/products/{slug}/latest-version', [LicenseApiController::class, 'latestVersion']);
    });
});
