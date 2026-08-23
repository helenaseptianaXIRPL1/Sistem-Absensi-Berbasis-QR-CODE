<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jabatan extends Model
{
    use HasFactory;


    protected $table = 'jabatan';

    protected $primaryKey = 'id_jabatan';

    public function getRouteKeyName(): string
    {
        return 'id_jabatan';
    }

    protected $fillable = [
        'id_jabatan',
        'nama_jabatan',
        'gaji_pokok',
    ];

    public function karyawans(): HasMany
    {
        return $this->hasMany(Karyawan::class, 'id_jabatan', 'id_jabatan');
    }
}