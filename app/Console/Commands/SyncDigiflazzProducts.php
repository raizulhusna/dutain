<?php

namespace App\Console\Commands;

use App\Services\DigiflazzService;
use Illuminate\Console\Command;

class SyncDigiflazzProducts extends Command
{
    protected $signature = 'digiflazz:sync {--cmd= : Sync specific type (prepaid/pasca). Leave empty for both.}';

    protected $description = 'Sync product price list from Digiflazz API to local database';

    public function handle(DigiflazzService $service): int
    {
        $cmd = $this->option('cmd');

        $this->info('Syncing Digiflazz products...');

        if ($cmd) {
            $this->info("Syncing {$cmd} products...");
            $result = $service->syncProducts($cmd);
            $this->info("Synced: {$result['synced']} products");
            if ($result['errors']) {
                $this->error("Errors: {$result['errors']}");
                return Command::FAILURE;
            }
        } else {
            $this->info('Syncing all products (prepaid + pasca)...');
            $result = $service->syncAll();
            $this->info("Prepaid synced: {$result['prepaid']['synced']} products");
            $this->info("Pasca synced: {$result['pasca']['synced']} products");
        }

        $this->info('Done!');
        return Command::SUCCESS;
    }
}
