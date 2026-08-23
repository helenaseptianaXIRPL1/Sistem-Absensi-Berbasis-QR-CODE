<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KalenderEksepsi extends Model
{
    use HasFactory;

        protected $fillable = [
        'tanggal',
        'status_hari',
        'keterangan',
    ];
}
