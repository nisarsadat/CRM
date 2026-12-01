<?php

namespace App\Console\Commands;

use App\Services\BillingSync;
use Illuminate\Console\Command;

class BillingSyncCommand extends Command
{
    protected $signature = 'billing:sync';

    protected $description = 'Recalculate stored subscription, invoice, and installment statuses';

    public function handle(BillingSync $sync): int
    {
        $result = $sync->run();
        $this->info("Subscriptions {$result['subscriptions']}, invoices {$result['invoices']}, installments {$result['installments']}.");

        return self::SUCCESS;
    }
}
