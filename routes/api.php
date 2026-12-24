<?php

use App\Http\Controllers\Api\Autom8\Autom8ChannelWebhookController;
use App\Http\Controllers\Api\Autom8\Autom8ConnectCallbackController;
use App\Http\Controllers\Api\Autom8\Autom8ConnectionChangedController;
use App\Http\Controllers\Api\Autom8\Autom8ReferralController;
use App\Http\Controllers\Api\Autom8\Lookup\Autom8ChildAttendanceLookupController;
use App\Http\Controllers\Api\Autom8\Lookup\Autom8ChildDetailsPatchController;
use App\Http\Controllers\Api\Autom8\Lookup\Autom8ChildEditLinkController;
use App\Http\Controllers\Api\Autom8\Lookup\Autom8ChildFamilyRequestsLookupController;
use App\Http\Controllers\Api\Autom8\Lookup\Autom8ChildFeesLookupController;
use App\Http\Controllers\Api\Autom8\Lookup\Autom8ChildHealthPatchController;
use App\Http\Controllers\Api\Autom8\Lookup\Autom8ChildInjuryNotesLookupController;
use App\Http\Controllers\Api\Autom8\Lookup\Autom8ChildLeaveLookupController;
use App\Http\Controllers\Api\Autom8\Lookup\Autom8ChildPickupsController;
use App\Http\Controllers\Api\Autom8\Lookup\Autom8ChildReceiptsLookupController;
use App\Http\Controllers\Api\Autom8\Lookup\Autom8GuardianLookupController;
use App\Http\Controllers\Api\Autom8\Lookup\Autom8StaticUpaClaimController;
use App\Http\Controllers\Api\Autom8\Lookup\Autom8VerificationChallengeController;
use App\Http\Controllers\Api\Autom8\Lookup\Autom8VerificationController;
use App\Http\Controllers\Api\Razorpay\RazorpayUpiWebhookController;
use App\Http\Controllers\Api\Scanner\ScannerDeviceController;
use App\Http\Controllers\Api\Scanner\ScannerScanController;
use App\Http\Controllers\Api\Scanner\ScannerSyncController;
use App\Http\Controllers\Api\V1\Parent\ParentAuthController;
use App\Http\Controllers\Api\V1\Parent\ParentChildAnnouncementsController;
use App\Http\Controllers\Api\V1\Parent\ParentChildAttendanceController;
use App\Http\Controllers\Api\V1\Parent\ParentChildCalendarController;
use App\Http\Controllers\Api\V1\Parent\ParentChildFamilyRequestsController;
use App\Http\Controllers\Api\V1\Parent\ParentChildFeesController;
use App\Http\Controllers\Api\V1\Parent\ParentChildHealthController;
use App\Http\Controllers\Api\V1\Parent\ParentChildInjuryNotesController;
use App\Http\Controllers\Api\V1\Parent\ParentChildLeaveController;
use App\Http\Controllers\Api\V1\Parent\ParentChildPaymentIntentController;
use App\Http\Controllers\Api\V1\Parent\ParentChildPickupsController;
use App\Http\Controllers\Api\V1\Parent\ParentChildReceiptsController;
use App\Http\Controllers\Api\V1\Parent\ParentChildTalkController;
use App\Http\Controllers\Api\V1\Parent\ParentChildTourController;
use App\Http\Controllers\Api\V1\Parent\ParentFaqController;
use App\Http\Controllers\Api\V1\Parent\ParentPaymentConfirmController;
use App\Http\Controllers\Api\V1\Parent\ParentProfileController;
use App\Http\Controllers\Api\V1\Parent\ParentReceiptPdfController;
use App\Http\Controllers\Api\V1\Parent\ParentReferralController;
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

Route::post('webhooks/razorpay/{school}', RazorpayUpiWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('webhooks.razorpay');

Route::post('v1/autom8/partner/connect-completed', Autom8ConnectCallbackController::class)
    ->name('api.autom8.partner.connect-completed');

Route::post('v1/autom8/partner/connection-changed', Autom8ConnectionChangedController::class)
    ->name('api.autom8.partner.connection-changed');

Route::post('v1/autom8/channels/{webhookChannelUuid}/events', Autom8ChannelWebhookController::class)
    ->name('api.autom8.channels.events');

Route::prefix('v1/autom8')
    ->middleware([AuthenticateAutom8PartnerLookup::class, 'throttle:autom8-lookup'])
    ->group(function (): void {
        Route::get('guardians', Autom8GuardianLookupController::class);
        Route::post('verification/challenge', Autom8VerificationChallengeController::class);
        Route::post('verification', Autom8VerificationController::class);
        Route::get('children/{childId}/attendance', Autom8ChildAttendanceLookupController::class);
        Route::get('children/{childId}/leave', [Autom8ChildLeaveLookupController::class, 'index']);
        Route::post('children/{childId}/leave', [Autom8ChildLeaveLookupController::class, 'store']);
        Route::get('children/{childId}/injury-notes', Autom8ChildInjuryNotesLookupController::class);
        Route::get('children/{childId}/family-requests', [Autom8ChildFamilyRequestsLookupController::class, 'index']);
        Route::post('children/{childId}/family-requests', [Autom8ChildFamilyRequestsLookupController::class, 'store']);
        Route::get('children/{childId}/fees', Autom8ChildFeesLookupController::class);
        Route::post('children/{childId}/fees/static-upa-claims', Autom8StaticUpaClaimController::class);
        Route::get('children/{childId}/receipts', Autom8ChildReceiptsLookupController::class);
        Route::post('children/{childId}/edit-link', Autom8ChildEditLinkController::class);
        Route::patch('children/{childId}/details', Autom8ChildDetailsPatchController::class);
        Route::patch('children/{childId}/health', Autom8ChildHealthPatchController::class);
        Route::get('children/{childId}/pickups', [Autom8ChildPickupsController::class, 'index']);
        Route::post('children/{childId}/pickups', [Autom8ChildPickupsController::class, 'store']);
        Route::post('referrals', Autom8ReferralController::class);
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
        Route::get('children/{studentRecord}/announcements', ParentChildAnnouncementsController::class);
        Route::get('children/{studentRecord}/leave', [ParentChildLeaveController::class, 'index']);
        Route::post('children/{studentRecord}/leave', [ParentChildLeaveController::class, 'store']);
        Route::get('children/{studentRecord}/injury-notes', ParentChildInjuryNotesController::class);
        Route::get('children/{studentRecord}/family-requests', [ParentChildFamilyRequestsController::class, 'index']);
        Route::post('children/{studentRecord}/family-requests', [ParentChildFamilyRequestsController::class, 'store']);
        Route::post('children/{studentRecord}/talk', [ParentChildTalkController::class, 'store']);
        Route::post('children/{studentRecord}/tour', [ParentChildTourController::class, 'store']);
        Route::post('children/{studentRecord}/payments/intent', ParentChildPaymentIntentController::class);
        Route::post('payments/{intent}/confirm', ParentPaymentConfirmController::class);
        Route::get('children/{studentRecord}/health', [ParentChildHealthController::class, 'show']);
        Route::patch('children/{studentRecord}/health', [ParentChildHealthController::class, 'update']);
        Route::get('children/{studentRecord}/pickups', [ParentChildPickupsController::class, 'index']);
        Route::post('children/{studentRecord}/pickups', [ParentChildPickupsController::class, 'store']);
        Route::match(['put', 'patch'], 'children/{studentRecord}/pickups/{pickup}', [ParentChildPickupsController::class, 'update']);
        Route::delete('children/{studentRecord}/pickups/{pickup}', [ParentChildPickupsController::class, 'destroy']);
        Route::post('referrals', [ParentReferralController::class, 'store']);
        Route::get('faq', ParentFaqController::class);
        Route::get('receipts/{receipt}/pdf', ParentReceiptPdfController::class)
            ->name('api.v1.parent.receipts.pdf');
    });
});
