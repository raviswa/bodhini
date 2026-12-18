<?php

namespace App\Http\Controllers\Api\Razorpay;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessRazorpayUpiWebhook;
use App\Models\School;
use App\Models\SchoolPaymentSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class RazorpayUpiWebhookController extends Controller
{
    public function __invoke(Request $request, School $school): Response
    {
        $settings = SchoolPaymentSetting::query()->where('school_id', $school->id)->first();

        if ($settings === null || blank($settings->razorpay_webhook_secret)) {
            return response('', SymfonyResponse::HTTP_UNAUTHORIZED);
        }

        $rawBody = $request->getContent();
        $signature = (string) $request->header('X-Razorpay-Signature', '');
        $expected = hash_hmac('sha256', $rawBody, (string) $settings->razorpay_webhook_secret);

        if ($signature === '' || !hash_equals($expected, $signature)) {
            return response('', SymfonyResponse::HTTP_UNAUTHORIZED);
        }

        /** @var array<string, mixed> $payload */
        $payload = json_decode($rawBody, true) ?? [];
        $createdAt = (int) ($payload['created_at'] ?? 0);
        $skew = (int) config('razorpay_upi_qr.webhook_clock_skew_seconds', 300);

        if ($createdAt > 0 && abs(now()->timestamp - $createdAt) > $skew) {
            return response('', SymfonyResponse::HTTP_UNAUTHORIZED);
        }

        ProcessRazorpayUpiWebhook::dispatch($school->id, $payload);

        return response('', SymfonyResponse::HTTP_OK);
    }
}
