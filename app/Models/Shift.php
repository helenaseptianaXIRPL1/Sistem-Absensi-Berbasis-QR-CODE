<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    use HasFactory;

    protected $table = 'shift';

    protected $primaryKey = 'id_shift';

    public $incrementing = true;

    protected $fillable = [
        'nama_shift',
        'jam_masuk',
        'jam_keluar',
        'gaji_magang',
    ];

    protected $appends = [
        'durasi_label',
    ];

    public function getRouteKeyName(): string
    {
        return 'id_shift';
    }

    public function getDurasiLabelAttribute(): string
    {
        if (!$this->jam_masuk || !$this->jam_keluar) {
            return '-';
        }

        [$inH, $inM] = array_map('intval', explode(':', substr((string) $this->jam_masuk, 0, 5)));
        [$outH, $outM] = array_map('intval', explode(':', substr((string) $this->jam_keluar, 0, 5)));

        $start = ($inH * 60) + $inM;
        $end = ($outH * 60) + $outM;

        if ($end <= $start) {
            $end += 24 * 60;
        }

        $totalMinutes = $end - $start;
        $hours = intdiv($totalMinutes, 60);
        $minutes = $totalMinutes % 60;

        return $minutes > 0 ? "{$hours} jam {$minutes} menit" : "{$hours} jam";
    }
}
