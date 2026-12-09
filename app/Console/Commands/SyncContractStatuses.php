<?php

namespace App\Console\Commands;

use App\Services\ContractStatusService;
use Illuminate\Console\Command;

class SyncContractStatuses extends Command
{
    protected $signature = 'contracts:sync-statuses';

    protected $description = 'Recompute contract statuses from their start and end dates';

    public function handle(ContractStatusService $statuses): int
    {
        $changed = $statuses->syncAll();

        $this->info("Contract statuses synchronized ({$changed} updated).");

        return self::SUCCESS;
    }
}
