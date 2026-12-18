<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class Cadangkan extends Command
{
    private const SIMPAN = 14;

    protected $signature = 'sims:cadangkan';

    protected $description = 'Mencadangkan database, scan surat, logo, berkas PPDB, dan bukti izin ke storage/app/private/cadangan (14 berkas terakhir disimpan)';

    public function handle(): int
    {
        $db = config('database.connections.'.config('database.default'));
        $disk = Storage::disk('local');
        $disk->makeDirectory('cadangan');
        $sql = tempnam(sys_get_temp_dir(), 'sims');

        try {
            // Password lewat environment, supaya tidak terlihat di daftar proses.
            $proses = Process::timeout(300)->env(['MYSQL_PWD' => (string) $db['password']])->run([
                config('sekolah.mysqldump'), "--host={$db['host']}", "--port={$db['port']}", "--user={$db['username']}",
                '--single-transaction', '--default-character-set=utf8mb4', "--result-file={$sql}", $db['database'],
            ]);
            if ($proses->failed()) {
                return $this->gagal($proses->errorOutput());
            }

            $nama = 'cadangan/sims-'.now()->format('Ymd-His').'.zip';
            $zip = new ZipArchive;
            if ($zip->open($disk->path($nama), ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                return $this->gagal('Berkas zip tidak bisa dibuat.');
            }
            $zip->addFile($sql, 'database.sql');
            // shortcut: setiap cadangan memuat ulang semua berkas, pisahkan berkas dari database jika satu zip melewati 1 GB
            foreach ([...$disk->allFiles('surat'), ...$disk->allFiles('logo'), ...$disk->allFiles('ppdb'), ...$disk->allFiles('izin')] as $berkas) {
                $zip->addFile($disk->path($berkas), $berkas);
            }
            if (! $zip->close()) {
                return $this->gagal('Berkas zip tidak bisa ditulis.');
            }
        } finally {
            @unlink($sql);
        }

        $disk->delete(collect($disk->files('cadangan'))->sortDesc()->skip(self::SIMPAN)->all());
        $this->info('Cadangan dibuat: '.$disk->path($nama));

        return self::SUCCESS;
    }

    private function gagal(string $pesan): int
    {
        Log::error('Cadangan gagal: '.$pesan);
        $this->error($pesan);

        return self::FAILURE;
    }
}
