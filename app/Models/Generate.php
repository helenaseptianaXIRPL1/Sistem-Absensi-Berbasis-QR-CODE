<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Generate extends Model
{
    use HasFactory;

        protected $table = 'generate';

        protected $primaryKey = 'id_generate';

        protected $fillable = [
            'nama',
            'tanggal',
            'type',
            'start_time',
            'end_time',
            'token',
            'latitude',
            'longitude',
            'radius_meter',
            'is_active',
            'scanned_count',
            'scanned_at',
            'scanned_by',
            'qr_image',
        ];

        protected $casts = [
            'tanggal' => 'date',
        ];
}