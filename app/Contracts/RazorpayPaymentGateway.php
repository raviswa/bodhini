<?php

namespace App\Contracts;

/**
 * Future online collection; Phase D ships a stub only.
 */
interface RazorpayPaymentGateway
{
    /**
     * @param  array{amount_paise: int, receipt: string, notes: array<string, string>}  $order
     * @return array{provider: string, order_id: string, status: string}
     */
    public function createOrder(array $order): array;
}