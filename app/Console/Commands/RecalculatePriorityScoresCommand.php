<?php

namespace App\Console\Commands;

use App\Services\Inventory\PriorityScoreEngine;
use Illuminate\Console\Command;

class RecalculatePriorityScoresCommand extends Command
{
    protected $signature = 'multiloja:recalculate-scores';

    protected $description = 'Recalcula os priority scores e classificação ABC de todos os produtos';

    public function handle(PriorityScoreEngine $engine): int
    {
        $this->info('Recalculando scores...');

        $stats = $engine->recalculateAll();

        $this->table(['Métrica', 'Valor'], [
            ['Produtos processados', $stats['processed']],
            ['Categoria A', $stats['categories']['A'] ?? 0],
            ['Categoria B', $stats['categories']['B'] ?? 0],
            ['Categoria C', $stats['categories']['C'] ?? 0],
        ]);

        $this->info('Concluído.');

        return self::SUCCESS;
    }
}
