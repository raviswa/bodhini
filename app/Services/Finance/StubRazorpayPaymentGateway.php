<?php

namespace App\Services\Finance;

use App\Contracts\RazorpayPaymentGateway;
use Illuminate\Support\Str;

class StubRazorpayPaymentGateway implements RazorpayPaymentGateway
{
    /**
     * @param  array{amount_paise: int, receipt: string, notes: array<string, string>}  $order
     * @return array{provider: string, order_id: string, status: string}
     */
    public function createOrder(array $order): array
    {
        return [
            'provider' => 'razorpay',
            'order_id' => 'order_stub_'.Str::lower(Str::random(12)),
            'status' => 'created',
        ];
    }
}
