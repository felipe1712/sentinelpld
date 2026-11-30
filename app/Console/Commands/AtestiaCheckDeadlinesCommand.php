<?php

namespace App\Console\Commands;

use App\Http\Controllers\Atestia\AtestiaHallazgoController;
use App\Models\Tenant;
use Illuminate\Console\Command;

class AtestiaCheckDeadlinesCommand extends Command
{
    protected $signature = 'atestia:check-deadlines';

    protected $description = 'Verifica acciones correctivas próximas a vencer o vencidas (M11) y genera alertas A20.';

    public function handle(AtestiaHallazgoController $controller): int
    {
        $total = 0;
        foreach (Tenant::where('activo', true)->pluck('id') as $tenantId) {
            $total += $controller->checkOverdue((int) $tenantId);
        }

        $this->info("Alertas A20 generadas: {$total}");
        return self::SUCCESS;
    }
}
