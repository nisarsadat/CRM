<?php

namespace App\Services;

use App\Models\InstallmentSchedule;
use App\Models\Invoice;
use App\Models\Subscription;

class BillingSync
{
    public function run(): array
    {
        $subscriptions = 0;
        $invoices = 0;
        $installments = 0;

        Subscription::query()->orderBy('id')->chunkById(200, function ($rows) use (&$subscriptions) {
            foreach ($rows as $row) {
                $status = $row->calculatedStatus();
                if ($row->status !== $status) {
                    $row->forceFill(['status' => $status])->saveQuietly();
                    $subscriptions++;
                }
            }
        });

        Invoice::query()->orderBy('id')->chunkById(200, function ($rows) use (&$invoices) {
            foreach ($rows as $row) {
                $status = $row->calculatedStatus();
                $balance = $row->cancelled_at ? '0.00' : $row->balance;
                if ($row->status !== $status || (string) $row->balance !== (string) $balance) {
                    $row->forceFill(['status' => $status, 'balance' => $balance])->saveQuietly();
                    $invoices++;
                }
            }
        });

        InstallmentSchedule::query()->orderBy('id')->chunkById(200, function ($rows) use (&$installments) {
            foreach ($rows as $row) {
                $status = $row->calculatedStatus();
                if ($row->status !== $status) {
                    $row->forceFill(['status' => $status])->saveQuietly();
                    $installments++;
                }
            }
        });

        return compact('subscriptions', 'invoices', 'installments');
    }
}
