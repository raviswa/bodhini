<?php

use App\Http\Controllers\Api\Scanner\ScannerDeviceController;
use App\Http\Controllers\Api\Scanner\ScannerScanController;
use App\Http\Controllers\Api\Scanner\ScannerSyncController;
use App\Http\Middleware\AuthenticateScannerDevice;
use Illuminate\Support\Facades\Route;

Route::prefix('scanner/v1')->group(function (): void {
    Route::middleware(['auth:web', 'throttle:30,1'])->group(function (): void {
        Route::get('devices/me', [ScannerDeviceController::class, 'index']);
        Route::post('devices', [ScannerDeviceController::class, 'store']);
        Route::delete('devices/{scannerDevice}', [ScannerDeviceController::class, 'destroy']);
    });

    Route::middleware([AuthenticateScannerDevice::class, 'throttle:120,1'])->group(function (): void {
        Route::post('scans', [ScannerScanController::class, 'store']);
        Route::post('sync', [ScannerSyncController::class, 'store']);
    });
});
