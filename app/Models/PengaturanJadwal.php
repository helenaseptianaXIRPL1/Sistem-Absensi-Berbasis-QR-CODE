<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PengaturanJadwal extends Model
{
    use HasFactory;

        protected $fillable = [
        'hari_id',
        'nama_hari',
        'is_libur',
        'is_setengah_hari',
        'jam_masuk',
        'jam_keluar',
        'batas_telat',
    ];

    protected $casts = [
        'is_libur' => 'boolean',
    ];
}
