<?php

use App\Support\SettingsStore;
use Illuminate\Support\Facades\Schedule;

Schedule::command('billing:sync')->dailyAt('00:10');
Schedule::command('notifications:generate')->dailyAt('00:20');

$backupTime = '02:00';

try {
    $configured = (string) SettingsStore::get('backup_time', '02:00');
    if (preg_match('/^\d{2}:\d{2}$/', $configured)) {
        $backupTime = $configured;
    }
} catch (Throwable) {
    $backupTime = '02:00';
}

Schedule::command('backup:run')
    ->dailyAt($backupTime)
    ->when(fn () => (bool) SettingsStore::get('backup_enabled', false));
