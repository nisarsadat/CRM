<?php

namespace App\Console\Commands;

use App\Services\NotificationGenerator;
use Illuminate\Console\Command;

class GenerateNotificationsCommand extends Command
{
    protected $signature = 'notifications:generate';

    protected $description = 'Create subscription, invoice, and installment reminders without duplicates';

    public function handle(NotificationGenerator $generator): int
    {
        $created = $generator->generate();
        $this->info("Created {$created} notifications.");

        return self::SUCCESS;
    }
}
