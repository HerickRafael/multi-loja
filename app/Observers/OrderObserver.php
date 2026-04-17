<?php

namespace App\Observers;

use App\Listeners\RecordDemandOnOrderPaid;
use App\Listeners\RecordReturnOnOrderCancelled;
use App\Models\Order;

class OrderObserver
{
    public function updated(Order $order): void
    {
        if (! $order->wasChanged('status')) {
            return;
        }

        $order->loadMissing('items');

        if ($order->status === Order::STATUS_PAID) {
            (new RecordDemandOnOrderPaid)->handle($order);
        }

        if ($order->status === Order::STATUS_CANCELED) {
            (new RecordReturnOnOrderCancelled)->handle($order);
        }
    }
}
