<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('magang', function (Blueprint $table) {
            if (!Schema::hasColumn('magang', 'id_shift_awal')) {
                $table->foreignId('id_shift_awal')
                    ->nullable()
                    ->after('id_departemen')
                    ->constrained('shift', 'id_shift')
                    ->nullOnDelete();
            }
        });

        // id_jabatan sudah nggak diisi lagi dari sisi magang (jabatan cuma buat karyawan),
        // jadi kolomnya dibikin nullable biar nggak nge-block insert.
        // total_gaji juga dikasih default 0, karena sekarang dihitung belakangan
        // lewat calculateTotalGaji(), bukan diisi manual saat data magang dibuat.
        // Pakai raw SQL biar nggak butuh package doctrine/dbal.
        DB::statement('ALTER TABLE magang MODIFY id_jabatan BIGINT UNSIGNED NULL');
        DB::statement('ALTER TABLE magang MODIFY total_gaji INT NOT NULL DEFAULT 0');
    }

    public function down(): void
    {
        Schema::table('magang', function (Blueprint $table) {
            if (Schema::hasColumn('magang', 'id_shift_awal')) {
                $table->dropForeign(['id_shift_awal']);
                $table->dropColumn('id_shift_awal');
            }
        });
    }
};
