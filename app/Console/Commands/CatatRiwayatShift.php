<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\ShiftRotasiService;
use Illuminate\Console\Command;

class CatatRiwayatShift extends Command
{
    /**
     * Nama & signature command di terminal.
     */
    protected $signature = 'shift:catat-riwayat';

    /**
     * Deskripsi command.
     */
    protected $description = 'Catat/refresh hasil rotasi shift minggu ini ke tabel riwayat_shift (log jadwal), lalu hitung ulang total gaji semua magang.';

    public function handle(ShiftRotasiService $rotasi): int
    {
        $rotasi->catatRiwayatMingguIni();

        $this->info('Riwayat shift minggu ini berhasil dicatat/di-refresh.');

        $jumlah = 0;
        User::where('role', 'magang')->with('magang')->get()->each(function (User $user) use (&$jumlah) {
            if ($user->magang) {
                $user->magang->calculateTotalGaji();
                $jumlah++;
            }
        });

        $this->info("Total gaji {$jumlah} magang berhasil dihitung ulang.");

        return self::SUCCESS;
    }
}
