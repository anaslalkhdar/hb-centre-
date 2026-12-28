<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class BackupDatabase extends Command
{
    protected $signature = 'hb:backup-database';

    protected $description = 'Sauvegarde la base du centre et conserve 14 jours d’archives';

    public function handle(): int
    {
        $directory = storage_path('app/private/backups');
        File::ensureDirectoryExists($directory);

        $stamp = now()->format('Ymd-His');
        $connection = config('database.default');
        $driver = config("database.connections.$connection.driver");

        if ($driver === 'sqlite') {
            $source = config("database.connections.$connection.database");
            if ($source === ':memory:' || ! is_file($source)) {
                $this->error('Aucune base SQLite à copier.');

                return self::FAILURE;
            }
            File::copy($source, $directory.DIRECTORY_SEPARATOR."hb-center-$stamp.sqlite");
        } elseif ($driver === 'pgsql') {
            $target = $directory.DIRECTORY_SEPARATOR."hb-center-$stamp.dump";
            $process = new Process([
                'pg_dump',
                '--format=custom',
                '--file='.$target,
                '--dbname='.config("database.connections.$connection.database"),
                '--host='.config("database.connections.$connection.host"),
                '--port='.config("database.connections.$connection.port"),
                '--username='.config("database.connections.$connection.username"),
            ], null, [
                'PGPASSWORD' => (string) config("database.connections.$connection.password"),
            ]);
            $process->setTimeout(300);
            $process->run();
            if (! $process->isSuccessful()) {
                $this->error($process->getErrorOutput());

                return self::FAILURE;
            }
        } else {
            $this->error("Sauvegarde non gérée pour le driver [$driver].");

            return self::FAILURE;
        }

        $keep = (int) config('hb.backup.keep_days');
        foreach (File::files($directory) as $file) {
            if ($file->getMTime() < now()->subDays($keep)->getTimestamp()) {
                File::delete($file->getPathname());
            }
        }

        $this->info('Sauvegarde enregistrée.');

        return self::SUCCESS;
    }
}
