<?php

namespace App\Listeners;

use App\Models\Order;
use App\Models\ProductDemandHistory;

/**
 * Quando um pedido é marcado como pago, registra a demanda de cada item.
 */
class RecordDemandOnOrderPaid
{
    public function handle(Order $order): void
    {
        if ($order->status !== Order::STATUS_PAID) {
            return;
        }

        $today = now()->toDateString();

        foreach ($order->items as $item) {
            if (! $item->product_id) {
                continue;
            }

            ProductDemandHistory::updateOrCreate(
                ['product_id' => $item->product_id, 'date' => $today],
                ['quantity_sold' => \DB::raw("quantity_sold + {$item->quantity}")],
            );
        }
    }
}
