<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;
use ZipArchive;

/** Satu arsip berisi basis data + berkas unggahan, supaya keduanya selalu cocok saat dipulihkan. */
class Backup
{
    public static function dir(): string
    {
        $dir = storage_path('backups');
        is_dir($dir) || mkdir($dir, 0700, true);

        return $dir;
    }

    public static function create(): string
    {
        $tmp = static::dir().'/.dump-'.bin2hex(random_bytes(4));
        $target = static::dir().'/educlass-'.now()->format('Ymd-His').'.zip';

        try {
            static::dump($tmp);
            $zip = new ZipArchive;
            if ($zip->open($target, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
                throw new RuntimeException('Arsip cadangan tidak bisa dibuat di '.static::dir());
            }
            $files = Storage::disk('local')->allFiles();
            $zip->addFromString('manifest.json', json_encode(['app' => 'educlass', 'driver' => static::driver(), 'created_at' => now()->toIso8601String(), 'files' => count($files), 'sha256' => hash_file('sha256', $tmp)], JSON_PRETTY_PRINT));
            $zip->addFile($tmp, 'database.dump');
            foreach ($files as $file) {
                $zip->addFile(Storage::disk('local')->path($file), 'berkas/'.$file);
            }
            if (! $zip->close()) {
                throw new RuntimeException('Arsip cadangan gagal ditulis. Periksa sisa ruang penyimpanan.');
            }
            chmod($target, 0600);
        } finally {
            @unlink($tmp);
        }

        return $target;
    }

    public static function restore(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Arsip tidak bisa dibuka.');
        }
        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
        if (($manifest['app'] ?? null) !== 'educlass') {
            throw new RuntimeException('Ini bukan arsip cadangan EduClass.');
        }
        if ($manifest['driver'] !== static::driver()) {
            throw new RuntimeException("Arsip dibuat dari {$manifest['driver']}, sedangkan aplikasi memakai ".static::driver().'.');
        }

        $tmp = static::dir().'/.restore-'.bin2hex(random_bytes(4));
        try {
            file_put_contents($tmp, $zip->getStream('database.dump'));
            if (! hash_equals($manifest['sha256'], hash_file('sha256', $tmp))) {
                throw new RuntimeException('Isi arsip rusak: sidik basis data tidak cocok.');
            }
            static::load($tmp);
        } finally {
            @unlink($tmp);
        }

        $restored = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (str_starts_with($name, 'berkas/') && ! str_ends_with($name, '/') && ! str_contains($name, '..')) {
                Storage::disk('local')->put(substr($name, 7), $zip->getStream($name)) && $restored++;
            }
        }
        if ($restored !== $manifest['files']) {
            throw new RuntimeException("Hanya {$restored} dari {$manifest['files']} berkas yang pulih.");
        }

        return ['created_at' => $manifest['created_at'], 'files' => $restored];
    }

    public static function driver(): string
    {
        $driver = DB::connection()->getDriverName();

        return $driver === 'mariadb' ? 'mysql' : $driver;
    }

    private static function dump(string $to): void
    {
        $c = DB::connection()->getConfig();
        match (static::driver()) {
            'sqlite' => DB::statement('VACUUM INTO ?', [$to]),
            'pgsql' => static::run(['pg_dump', '--format=custom', '--no-owner', '--no-privileges', '-h', $c['host'], '-p', (string) $c['port'], '-U', $c['username'], '-f', $to, $c['database']], ['PGPASSWORD' => $c['password']]),
            'mysql' => static::run(['mysqldump', '--single-transaction', '--no-tablespaces', '--add-drop-table', '-h', $c['host'], '-P', (string) $c['port'], '-u', $c['username'], '--result-file='.$to, $c['database']], ['MYSQL_PWD' => $c['password']]),
        };
    }

    private static function load(string $from): void
    {
        $c = DB::connection()->getConfig();
        switch (static::driver()) {
            case 'sqlite':
                DB::disconnect();
                foreach (['-wal', '-shm'] as $suffix) {
                    @unlink($c['database'].$suffix);
                }
                copy($from, $c['database']) || throw new RuntimeException('Basis data tidak bisa ditulis.');
                DB::reconnect();
                break;
            case 'pgsql':
                static::run(['pg_restore', '--clean', '--if-exists', '--no-owner', '--no-privileges', '--single-transaction', '-h', $c['host'], '-p', (string) $c['port'], '-U', $c['username'], '-d', $c['database'], $from], ['PGPASSWORD' => $c['password']]);
                break;
            default:
                $process = new Process(['mysql', '-h', $c['host'], '-P', (string) $c['port'], '-u', $c['username'], $c['database']], null, ['MYSQL_PWD' => $c['password']], fopen($from, 'r'), 1800);
                $process->mustRun();
        }
    }

    private static function run(array $command, array $env): void
    {
        $process = new Process($command, null, $env, null, 1800);
        $process->run();
        if (! $process->isSuccessful()) {
            throw new RuntimeException($command[0].' gagal: '.trim($process->getErrorOutput()));
        }
    }
}
