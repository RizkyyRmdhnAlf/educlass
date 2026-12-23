<?php

namespace App\Console\Commands;

use App\Support\Backup;
use Illuminate\Console\Command;

class BackupCommand extends Command
{
    protected $signature = 'educlass:cadangkan {--simpan=14 : Jumlah cadangan terbaru yang dipertahankan}';

    protected $description = 'Mencadangkan basis data dan berkas unggahan ke storage/backups';

    public function handle(): int
    {
        $path = Backup::create();
        $all = glob(Backup::dir().'/educlass-*.zip');
        rsort($all);
        array_map('unlink', array_slice($all, max(1, (int) $this->option('simpan'))));
        $this->info('Cadangan dibuat: '.$path.' ('.round(filesize($path) / 1048576, 1).' MB)');

        return self::SUCCESS;
    }
}
