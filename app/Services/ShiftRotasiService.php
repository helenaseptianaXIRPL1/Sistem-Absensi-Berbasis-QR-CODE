<?php

namespace App\Services;

use App\Models\RiwayatShift;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;

class ShiftRotasiService
{
    /**
     * Hitung shift yang sedang aktif buat seorang user, berdasarkan shift_awal
     * dan tanggal_mulai yang tersimpan di data karyawan/magang-nya.
     * Return null kalau:
     * - user belum punya id_shift_awal/tanggal_mulai
     * - data master shift bukan persis 2 baris
     * - magang sudah melewati tanggal_selesai (sudah tidak aktif lagi)
     */
    public function shiftAktif(User $user): ?Shift
    {
        $anchor = $this->ambilAnchor($user);

        if (!$anchor) {
            return null;
        }

        [$idShiftAwal, $tanggalMulai] = $anchor;

        $shiftList = Shift::orderBy('id_shift')->get();

        if ($shiftList->count() !== 2) {
            return null; // rotasi cuma jalan kalau shift-nya persis 2
        }

        $shiftLainnya = $shiftList->first(fn ($s) => $s->id_shift !== $idShiftAwal);
        $shiftAwal    = $shiftList->firstWhere('id_shift', $idShiftAwal);

        if (!$shiftAwal || !$shiftLainnya) {
            return null; // id_shift_awal-nya tidak valid/sudah dihapus
        }

        $hariBerlalu = Carbon::parse($tanggalMulai)->startOfDay()->diffInDays(now()->startOfDay());
        $mingguKe    = intdiv($hariBerlalu, 7);

        return $mingguKe % 2 === 0 ? $shiftAwal : $shiftLainnya;
    }

    /**
     * Ambil [id_shift_awal, tanggal_mulai] dari data karyawan atau magang milik user ini.
     * Khusus magang: kalau tanggal_selesai sudah lewat, dianggap tidak punya shift aktif lagi.
     */
    private function ambilAnchor(User $user): ?array
    {

        if ($user->role === 'magang' && $user->magang) {
            $magang = $user->magang;

            if (!$magang->id_shift_awal || !$magang->tanggal_mulai) {
                return null;
            }

            // Magang yang masa kontraknya sudah lewat tidak punya shift aktif lagi
            if ($magang->tanggal_selesai && Carbon::parse($magang->tanggal_selesai)->startOfDay()->isPast()) {
                return null;
            }

            return [$magang->id_shift_awal, $magang->tanggal_mulai];
        }

        return null;
    }

    /**
     * Awal minggu berjalan (Senin) buat keperluan pencatatan log.
     */
    public function mingguIni(): array
    {
        $mulai   = now()->startOfWeek();
        $selesai = $mulai->copy()->addDays(6);

        return [$mulai->toDateString(), $selesai->toDateString()];
    }

    /**
     * Catat/refresh hasil rotasi minggu ini ke tabel riwayat_shift (log).
     * Dipanggil otomatis tiap Senin lewat scheduler, dan juga dipanggil ulang
     * di awal proses export biar datanya selalu up-to-date walau scheduler
     * belum sempat jalan atau ada perubahan data di tengah minggu.
     *
     * Magang yang sekarang tidak punya shift aktif (kontrak habis, dsb)
     * baris log minggu-ininya (kalau ada dari sebelumnya) ikut dibersihkan,
     * supaya log minggu berjalan selalu mencerminkan kondisi terkini.
     */
    public function catatRiwayatMingguIni(): void
    {
        [$mingguMulai, $mingguSelesai] = $this->mingguIni();

        $users = User::where('role', 'magang')->with('magang')->get();

        foreach ($users as $user) {
            $shift = $this->shiftAktif($user);

            if (!$shift) {
                // Nggak ada shift aktif -> pastikan tidak ada log nyasar buat minggu ini
                RiwayatShift::where('user_id', $user->id)
                    ->where('minggu_mulai', $mingguMulai)
                    ->delete();

                continue;
            }

            RiwayatShift::updateOrCreate(
                [
                    'user_id'      => $user->id,
                    'minggu_mulai' => $mingguMulai,
                ],
                [
                    'id_shift'              => $shift->id_shift,
                    'minggu_selesai'        => $mingguSelesai,
                    'gaji_magang_saat_itu'  => $shift->gaji_magang ?? 0,
                ]
            );
        }
    }
}
