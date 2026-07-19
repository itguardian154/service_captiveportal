<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncMarketingContacts extends Command
{
    protected $signature = 'marketing:sync-contacts {--dry-run : Hanya tampilkan data yatim tanpa menghapus}';

    protected $description = 'Hapus kontak marketing yang usernya sudah tidak ada lagi di tabel users (sinkronisasi IT <-> Marketing)';

    public function handle(): int
    {
        $activePhones = DB::table('users')
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->pluck('phone')
            ->map(fn ($p) => trim((string) $p))
            ->filter(fn ($p) => $p !== '')
            ->unique()
            ->values()
            ->all();

        $orphans = DB::table('contacts')
            ->whereNotNull('whatsapp')
            ->where('whatsapp', '!=', '')
            ->whereNotIn('whatsapp', $activePhones)
            ->get();

        if ($orphans->isEmpty()) {
            $this->info('Tidak ada kontak yatim. Data marketing sudah sinkron dengan users.');
            return self::SUCCESS;
        }

        $this->warn("Ditemukan {$orphans->count()} kontak yatim (user aslinya sudah terhapus):");
        $this->table(
            ['id', 'name', 'whatsapp', 'provinsi', 'kabupaten'],
            $orphans->map(fn ($c) => [$c->id, $c->name, $c->whatsapp, $c->provinsi, $c->kabupaten])
        );

        if ($this->option('dry-run')) {
            $this->info('Dry-run aktif, tidak ada data yang dihapus.');
            return self::SUCCESS;
        }

        $ids = $orphans->pluck('id')->all();
        $deleted = DB::table('contacts')->whereIn('id', $ids)->delete();

        $this->info("{$deleted} kontak yatim berhasil dihapus. Marketing sekarang sinkron dengan IT.");

        return self::SUCCESS;
    }
}