<?php

namespace App\Services;

use App\Support\ActivityLogger;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class BackupService
{
    public function list(): array
    {
        $directory = $this->directory();

        if (! is_dir($directory)) {
            return [];
        }

        return collect(File::files($directory))
            ->filter(fn ($file) => $this->validName($file->getFilename()))
            ->sortByDesc(fn ($file) => $file->getMTime())
            ->map(fn ($file) => [
                'name' => $file->getFilename(),
                'size' => $file->getSize(),
                'created_at' => date('c', $file->getMTime()),
            ])
            ->values()
            ->all();
    }

    public function create(): string
    {
        $this->assertMysql();
        $filename = 'crm-'.now()->format('Ymd-His').'.sql';
        $path = $this->directory().DIRECTORY_SEPARATOR.$filename;
        File::ensureDirectoryExists($this->directory());

        $config = config('database.connections.mysql');
        $process = new Process([
            $this->binary('mysqldump', env('MYSQLDUMP_PATH')),
            '--host='.$config['host'],
            '--port='.$config['port'],
            '--user='.$config['username'],
            '--single-transaction',
            '--routines',
            '--result-file='.$path,
            $config['database'],
        ], null, $this->environment($config['password'] ?? ''));
        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful() || ! is_file($path)) {
            if (is_file($path)) {
                File::delete($path);
            }

            throw new RuntimeException(trim($process->getErrorOutput()) ?: 'Database backup failed.');
        }

        ActivityLogger::log('backup.created', __('activity.backup_created', ['name' => $filename]));

        return $filename;
    }

    public function restore(string $filename): void
    {
        $this->assertMysql();
        $path = $this->path($filename);
        $config = config('database.connections.mysql');
        $process = new Process([
            $this->binary('mysql', env('MYSQL_PATH')),
            '--host='.$config['host'],
            '--port='.$config['port'],
            '--user='.$config['username'],
            $config['database'],
        ], null, $this->environment($config['password'] ?? ''));
        $process->setTimeout(300);
        $process->setInput(file_get_contents($path));
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException(trim($process->getErrorOutput()) ?: 'Database restore failed.');
        }

        ActivityLogger::log('backup.restored', __('activity.backup_restored', ['name' => $filename]));
    }

    public function path(string $filename): string
    {
        if (! $this->validName($filename)) {
            throw new RuntimeException('Invalid backup file.');
        }

        $path = $this->directory().DIRECTORY_SEPARATOR.$filename;

        if (! is_file($path)) {
            throw new RuntimeException('Backup file was not found.');
        }

        return $path;
    }

    public function delete(string $filename): void
    {
        File::delete($this->path($filename));
        ActivityLogger::log('backup.deleted', __('activity.backup_deleted', ['name' => $filename]));
    }

    private function directory(): string
    {
        return storage_path('app/backups');
    }

    private function validName(string $filename): bool
    {
        return (bool) preg_match('/^crm-\d{8}-\d{6}\.sql$/', $filename);
    }

    private function assertMysql(): void
    {
        if (config('database.default') !== 'mysql') {
            throw new RuntimeException('Backup and restore require the mysql connection.');
        }
    }

    private function environment(?string $password): array
    {
        $env = getenv();
        $env = is_array($env) ? $env : [];

        if ($password !== null && $password !== '') {
            $env['MYSQL_PWD'] = $password;
        }

        return $env;
    }

    private function binary(string $name, ?string $configured): string
    {
        if ($configured && is_file($configured)) {
            return $configured;
        }

        $found = (new ExecutableFinder)->find($name);

        if ($found) {
            return $found;
        }

        $windows = 'C:\\xampp\\mysql\\bin\\'.$name.'.exe';

        if (is_file($windows)) {
            return $windows;
        }

        throw new RuntimeException($name.' was not found. Set MYSQLDUMP_PATH and MYSQL_PATH.');
    }
}
