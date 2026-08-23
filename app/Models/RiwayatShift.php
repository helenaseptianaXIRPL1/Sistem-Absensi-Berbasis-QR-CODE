<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiwayatShift extends Model
{
    use HasFactory;

    protected $table = 'riwayat_shift';

    protected $fillable = [
        'user_id',
        'id_shift',
        'minggu_mulai',
        'minggu_selesai',
        'gaji_magang_saat_itu',
    ];

    protected $casts = [
        'minggu_mulai'   => 'date',
        'minggu_selesai' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class, 'id_shift', 'id_shift');
    }
}