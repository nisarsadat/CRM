<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'backup:run';

    protected $description = 'Write a SQL backup of the application database';

    public function handle(BackupService $backups): int
    {
        $name = $backups->create();
        $this->info($name);

        return self::SUCCESS;
    }
}
