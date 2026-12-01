<?php

namespace App\Services;

use App\Models\Sequence;
use App\Support\SettingsStore;
use Illuminate\Support\Facades\DB;

class SequenceService
{
    public function next(string $key): string
    {
        $year = (string) now()->year;
        $padding = max(1, (int) SettingsStore::get('number_padding', 6));
        $prefix = match ($key) {
            'invoice' => (string) SettingsStore::get('invoice_prefix', 'INV'),
            'receipt' => (string) SettingsStore::get('receipt_prefix', 'RCPT'),
            'customer' => (string) SettingsStore::get('customer_prefix', 'CUS'),
            default => strtoupper($key),
        };

        $number = DB::transaction(function () use ($key, $year) {
            Sequence::query()->insertOrIgnore([
                'key' => $key,
                'period' => $year,
                'last_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $sequence = Sequence::query()
                ->where('key', $key)
                ->where('period', $year)
                ->lockForUpdate()
                ->firstOrFail();

            $sequence->last_number++;
            $sequence->save();

            return $sequence->last_number;
        });

        return $prefix.'-'.$year.'-'.str_pad((string) $number, $padding, '0', STR_PAD_LEFT);
    }
}
