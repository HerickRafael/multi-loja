<?php

namespace App\Console\Commands;

use App\Models\Cart;
use Illuminate\Console\Command;

class CleanupAbandonedCartsCommand extends Command
{
    protected $signature = 'multiloja:cleanup-abandoned-carts
        {--days=7 : Dias de inatividade para considerar abandonado}';

    protected $description = 'Remove carrinhos abandonados e seus itens';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $threshold = now()->subDays($days);

        $count = Cart::where('updated_at', '<', $threshold)
            ->whereDoesntHave('order')
            ->delete();

        $this->info("Deleted {$count} abandoned carts older than {$days} days.");

        return self::SUCCESS;
    }
}
