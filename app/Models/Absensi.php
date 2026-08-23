<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Absensi extends Model
{
    protected $table = 'kehadiran';

    protected $primaryKey = 'id';

    protected $fillable = [
        'user_id',
        'tanggal',
        'id_generate',
        'waktu_masuk',
        'status',
        'ket',
        'alasan',
        'approval_status',
        'approved_by',
        'approved_at',
        'file_bukti',
        'latitude',
        'longitude',
    ];

    /**
     * Get the user that owns the attendance.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the QR code that owns the attendance.
     */
    public function generate(): BelongsTo
    {
        return $this->belongsTo(Generate::class, 'id_generate');
    }

    /**
     * HRD yang memproses (approve/reject) pengajuan izin/sakit ini.
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    protected $casts = [
        'tanggal' => 'date',
        'approved_at' => 'datetime',
    ];
}
