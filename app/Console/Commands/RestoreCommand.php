<?php

namespace App\Console\Commands;

use App\Support\Backup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class RestoreCommand extends Command
{
    protected $signature = 'educlass:pulihkan {arsip : Lokasi berkas .zip cadangan} {--ya : Lewati konfirmasi}';

    protected $description = 'Memulihkan basis data dan berkas dari cadangan. Data sekarang akan ditimpa.';

    public function handle(): int
    {
        $path = $this->argument('arsip');
        if (! is_file($path)) {
            $this->error('Arsip tidak ditemukan: '.$path);

            return self::FAILURE;
        }
        if (! $this->option('ya') && ! $this->confirm('Semua data sekarang akan diganti isi cadangan. Lanjut?')) {
            return self::FAILURE;
        }

        $this->callSilently('down');
        try {
            $info = Backup::restore($path);
            Cache::flush();
        } finally {
            $this->callSilently('up');
        }
        $this->info("Pulih dari cadangan {$info['created_at']}: basis data dan {$info['files']} berkas.");

        return self::SUCCESS;
    }
}
