<?php

namespace App\Listeners;

use App\Models\Order;
use App\Models\ProductDemandHistory;

/**
 * Quando um pedido é cancelado, registra a devolução da demanda.
 */
class RecordReturnOnOrderCancelled
{
    public function handle(Order $order): void
    {
        if ($order->status !== Order::STATUS_CANCELED) {
            return;
        }

        $today = now()->toDateString();

        foreach ($order->items as $item) {
            if (! $item->product_id) {
                continue;
            }

            ProductDemandHistory::updateOrCreate(
                ['product_id' => $item->product_id, 'date' => $today],
                ['quantity_returned' => \DB::raw("quantity_returned + {$item->quantity}")],
            );
        }
    }
}
