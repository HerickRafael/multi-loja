<?php

namespace App\Notifications;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BackInStockNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Product $product,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $productName = $this->product->name;
        $url = url("/produto/{$this->product->slug}");

        return (new MailMessage)
            ->subject("Produto disponível: {$productName}")
            ->greeting('Boas notícias!')
            ->line("O produto **{$productName}** que você estava esperando voltou ao estoque.")
            ->action('Ver Produto', $url)
            ->line('Corra para garantir o seu antes que esgote novamente!');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'product_id' => $this->product->id,
            'product_name' => $this->product->name,
        ];
    }
}
