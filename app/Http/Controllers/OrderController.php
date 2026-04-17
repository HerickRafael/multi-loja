<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class OrderController extends Controller
{
    public function show(Request $request, Order $order)
    {
        $sessionEmail = (string) session('checkout.last_order_email', '');
        $sessionOrderUuid = (string) session('checkout.last_order_uuid', '');

        $emailMatches = $sessionEmail !== ''
            && mb_strtolower($sessionEmail) === mb_strtolower((string) ($order->customer_email ?? ''));
        $uuidMatches = $sessionOrderUuid !== ''
            && $sessionOrderUuid === (string) $order->uuid;

        if (! $emailMatches || ! $uuidMatches) {
            throw new NotFoundHttpException();
        }

        $order->load(['items', 'payments', 'events', 'shippingAddress']);

        return view('storefront.orders.show', [
            'order' => $order,
        ]);
    }
}