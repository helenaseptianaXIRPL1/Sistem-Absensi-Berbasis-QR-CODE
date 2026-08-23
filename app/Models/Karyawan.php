<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Karyawan extends Model
{
    use HasFactory;

    protected $table = 'karyawan';
    protected $primaryKey = 'id_karyawan';

    public function getRouteKeyName(): string
    {
        return 'id_karyawan';
    }

    protected $fillable = [
        'id_karyawan',
        'nik',
        'user_id',
        'id_jabatan',
        'id_departemen',
        'nohp',
        'jenis_kelamin',
        'tgl_bergabung',
        'status',
        'total_gaji',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'id_jabatan', 'id_jabatan');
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
        $gajiPokok      = $this->jabatan->gaji_pokok ?? 0;          // ← huruf kecil, tanpa ()
        $jumlahHadir    = $this->absensi()->where('status', 'hadir')->count();
        $totalLemburJam = $this->lembur()->where('status', 'disetujui')->sum('durasi_jam');

        $totalGaji = ($gajiPokok * $jumlahHadir) + ($totalLemburJam * 10000);

        $this->update(['total_gaji' => $totalGaji]);

        return $totalGaji;
    }
}