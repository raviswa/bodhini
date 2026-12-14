<?php

use App\Http\Controllers\Api\Autom8\Autom8ChannelWebhookController;
use App\Http\Controllers\Api\Autom8\Autom8ConnectCallbackController;
use App\Http\Controllers\Api\Autom8\Lookup\Autom8ChildAttendanceLookupController;
use App\Http\Controllers\Api\Autom8\Lookup\Autom8ChildFeesLookupController;
use App\Http\Controllers\Api\Autom8\Lookup\Autom8ChildReceiptsLookupController;
use App\Http\Controllers\Api\Autom8\Lookup\Autom8GuardianLookupController;
use App\Http\Controllers\Api\Autom8\Lookup\Autom8VerificationController;
use App\Http\Controllers\Api\Scanner\ScannerDeviceController;
use App\Http\Controllers\Api\Scanner\ScannerScanController;
use App\Http\Controllers\Api\Scanner\ScannerSyncController;
use App\Http\Controllers\Api\V1\Parent\ParentAuthController;
use App\Http\Controllers\Api\V1\Parent\ParentChildAttendanceController;
use App\Http\Controllers\Api\V1\Parent\ParentChildCalendarController;
use App\Http\Controllers\Api\V1\Parent\ParentChildFeesController;
use App\Http\Controllers\Api\V1\Parent\ParentChildReceiptsController;
use App\Http\Controllers\Api\V1\Parent\ParentFaqController;
use App\Http\Controllers\Api\V1\Parent\ParentProfileController;
use App\Http\Controllers\Api\V1\Parent\ParentReceiptPdfController;
use App\Http\Middleware\AuthenticateAutom8PartnerLookup;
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

Route::post('v1/autom8/partner/connect-completed', Autom8ConnectCallbackController::class)
    ->name('api.autom8.partner.connect-completed');

Route::post('v1/autom8/channels/{webhookChannelUuid}/events', Autom8ChannelWebhookController::class)
    ->name('api.autom8.channels.events');

Route::prefix('v1/autom8')
    ->middleware([AuthenticateAutom8PartnerLookup::class, 'throttle:autom8-lookup'])
    ->group(function (): void {
        Route::get('guardians', Autom8GuardianLookupController::class);
        Route::post('verification', Autom8VerificationController::class);
        Route::get('children/{childId}/attendance', Autom8ChildAttendanceLookupController::class);
        Route::get('children/{childId}/fees', Autom8ChildFeesLookupController::class);
        Route::get('children/{childId}/receipts', Autom8ChildReceiptsLookupController::class);
    });

Route::prefix('v1')->group(function (): void {
    Route::middleware('throttle:10,1')->group(function (): void {
        Route::post('auth/otp/request', [ParentAuthController::class, 'requestOtp']);
        Route::post('auth/otp/verify', [ParentAuthController::class, 'verifyOtp']);
    });

    Route::middleware(['auth:sanctum', 'parent.api', 'throttle:60,1'])->group(function (): void {
        Route::get('me', [ParentProfileController::class, 'me']);
        Route::get('children', [ParentProfileController::class, 'children']);
        Route::get('children/{studentRecord}/attendance', ParentChildAttendanceController::class);
        Route::get('children/{studentRecord}/fees', ParentChildFeesController::class);
        Route::get('children/{studentRecord}/calendar', ParentChildCalendarController::class);
        Route::get('children/{studentRecord}/receipts', ParentChildReceiptsController::class);
        Route::get('faq', ParentFaqController::class);
        Route::get('receipts/{receipt}/pdf', ParentReceiptPdfController::class)
            ->name('api.v1.parent.receipts.pdf');
    });
});
