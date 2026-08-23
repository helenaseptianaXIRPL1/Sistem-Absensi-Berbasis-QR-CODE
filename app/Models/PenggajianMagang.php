<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenggajianMagang extends Model
{
    use HasFactory;

    protected $table = 'penggajian_magang';

    protected $fillable = [
        'id_magang',
        'user_id',
        'periode_mulai',
        'periode_selesai',
        'gaji_pokok_per_hari',
        'jumlah_hadir',
        'jumlah_alpha',
        'jumlah_izin_sakit',
        'jam_lembur',
        'total_lembur',
        'total_gaji',
        'status',
        'dibayar_pada',
        'dibayar_oleh',
        'catatan',
    ];

    protected $casts = [
        'periode_mulai'   => 'date',
        'periode_selesai' => 'date',
        'dibayar_pada'    => 'datetime',
        'jam_lembur'      => 'float',
    ];

    public function magang(): BelongsTo
    {
        return $this->belongsTo(Magang::class, 'id_magang', 'id_magang');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function dibayarOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibayar_oleh', 'id');
    }

    public function isDibayar(): bool
    {
        return $this->status === 'dibayar';
    }
}
