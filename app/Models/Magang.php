<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Magang extends Model
{
    use HasFactory;

    protected $table = 'magang';

    protected $primaryKey = 'id_magang';

    protected $fillable = [
        'user_id',
        'id_departemen',
        'id_shift_awal',
        'asal_sekolah',
        'no_hp',
        'jenis_kelamin',
        'tanggal_mulai',
        'tanggal_selesai',
        'pembimbing',
        'total_gaji',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function shiftAwal(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'id_shift_awal', 'id_shift');
    }


    public function departemen(): BelongsTo
    {
        return $this->belongsTo(Departemen::class, 'id_departemen', 'id_departemen');
    }

      // Relasi absensi — wajib ada
    public function absensi()
    {
        return $this->hasManyThrough(
            Absensi::class,
            User::class,
            'id',       // FK di tabel users
            'user_id',  // FK di tabel kehadiran
            'user_id',  // local key di karyawan
            'id'        // local key di users
        );
    }

    // Relasi lembur — wajib ada
    public function lembur()
    {
        return $this->hasManyThrough(
            Lembur::class,
            User::class,
            'id',
            'user_id',
            'user_id',
            'id'
        );
    }

    public function calculateTotalGaji()
    {
        // Tarif shift_awal dipakai sebagai fallback buat kehadiran yang
        // tanggalnya belum kecatat di riwayat_shift (misal: minggu berjalan
        // sebelum job mingguan sempat jalan, atau data lama sebelum fitur
        // rotasi ini ada).
        $gajiFallback = $this->shiftAwal->gaji_magang ?? 0;

        $riwayatShifts = RiwayatShift::where('user_id', $this->user_id)
            ->orderBy('minggu_mulai')
            ->get();

        $totalGajiHadir = 0;
        $tanggalTerhitung = [];

        foreach ($riwayatShifts as $riwayat) {
            $tanggalHadirMingguIni = $this->absensi()
                ->where('status', 'hadir')
                ->whereBetween('tanggal', [$riwayat->minggu_mulai, $riwayat->minggu_selesai])
                ->pluck('tanggal');

            $totalGajiHadir += $tanggalHadirMingguIni->count() * ($riwayat->gaji_magang_saat_itu ?? 0);
            $tanggalTerhitung = array_merge($tanggalTerhitung, $tanggalHadirMingguIni->all());
        }

        $hadirBelumTercatat = $this->absensi()
            ->where('status', 'hadir')
            ->whereNotIn('tanggal', $tanggalTerhitung)
            ->count();

        $totalGajiHadir += $hadirBelumTercatat * $gajiFallback;

        $totalLemburJam = $this->lembur()->where('status', 'disetujui')->sum('durasi_jam');

        $totalGaji = $totalGajiHadir + ($totalLemburJam * 10000);

        $this->update(['total_gaji' => $totalGaji]);

        return $totalGaji;
    }
}
