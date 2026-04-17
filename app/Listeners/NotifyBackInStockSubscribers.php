<?php

namespace App\Listeners;

use App\Models\Product;
use App\Models\StockNotificationSubscriber;
use App\Notifications\BackInStockNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Quando um produto volta ao estoque (quantity > 0 após snapshot com qty = 0),
 * notifica todos os subscribers pendentes.
 */
class NotifyBackInStockSubscribers
{
    public function handle(Product $product, int $newQuantity): void
    {
        if ($newQuantity <= 0) {
            return;
        }

        $subscribers = StockNotificationSubscriber::where('product_id', $product->id)
            ->pending()
            ->get();

        if ($subscribers->isEmpty()) {
            return;
        }

        $notification = new BackInStockNotification($product);

        foreach ($subscribers as $subscriber) {
            try {
                Notification::route('mail', $subscriber->email)
                    ->notify($notification);

                $subscriber->update(['notified_at' => now()]);
            } catch (\Throwable $e) {
                Log::warning('[BackInStock] Failed to notify', [
                    'subscriber_id' => $subscriber->id,
                    'email' => $subscriber->email,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Log::info('[BackInStock] Notified subscribers', [
            'product_id' => $product->id,
            'count' => $subscribers->count(),
        ]);
    }
}
