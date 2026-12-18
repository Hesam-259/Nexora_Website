<?php

use App\Http\Controllers\Api\LicenseApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:60,1')->group(function () {
    Route::get('/health', fn () => response()->json(['ok' => true, 'version' => 'v1']));

    // Machine endpoints require a bearer API token with an explicit ability.
    // License keys and secrets are only accepted in POST bodies, never in query strings.
    Route::middleware('api.token:licenses.validate')->post('/licenses/validate', [LicenseApiController::class, 'validateKey']);
    Route::middleware('api.token:licenses.activate')->post('/licenses/activate', [LicenseApiController::class, 'activate']);
    Route::middleware('api.token:licenses.deactivate')->post('/licenses/deactivate', [LicenseApiController::class, 'deactivate']);
    Route::middleware('api.token:releases.read')->post('/products/{slug}/latest-version', [LicenseApiController::class, 'latestVersion']);
});
