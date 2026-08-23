<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;


class Departemen extends Model
{
    use HasFactory;

    protected $table = 'departemen';

    protected $primaryKey = 'id_departemen';

    public function getRouteKeyName(): string
    {
        return 'id_departemen';
    }

    protected $fillable = [
        'id_departemen',
        'nama_departemen',
    ];

        public function karyawans(): HasMany
    {
        return $this->hasMany(Karyawan::class, 'id_departemen', 'id_departemen');
    }
}