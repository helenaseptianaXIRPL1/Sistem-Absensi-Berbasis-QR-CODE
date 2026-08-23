<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('riwayat_shift', function (Blueprint $table) {
            if (!Schema::hasColumn('riwayat_shift', 'user_id')) {
                $table->foreignId('user_id')->after('id')->constrained('users')->cascadeOnDelete();
            }
            if (!Schema::hasColumn('riwayat_shift', 'id_shift')) {
                $table->foreignId('id_shift')->after('user_id')->constrained('shift', 'id_shift')->cascadeOnDelete();
            }
            if (!Schema::hasColumn('riwayat_shift', 'minggu_mulai')) {
                $table->date('minggu_mulai')->after('id_shift');
            }
            if (!Schema::hasColumn('riwayat_shift', 'minggu_selesai')) {
                $table->date('minggu_selesai')->after('minggu_mulai');
            }
            if (!Schema::hasColumn('riwayat_shift', 'gaji_magang_saat_itu')) {
                $table->integer('gaji_magang_saat_itu')->default(0)->after('minggu_selesai');
            }
        });

        // Satu user cuma boleh punya satu baris log per minggu.
        Schema::table('riwayat_shift', function (Blueprint $table) {
            if (!Schema::hasColumn('riwayat_shift', 'user_id') === false) {
                try {
                    $table->unique(['user_id', 'minggu_mulai'], 'riwayat_shift_user_minggu_unique');
                } catch (\Throwable $e) {
                    // sudah ada, aman diabaikan
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('riwayat_shift', function (Blueprint $table) {
            $table->dropUnique('riwayat_shift_user_minggu_unique');
            $table->dropForeign(['user_id']);
            $table->dropForeign(['id_shift']);
            $table->dropColumn(['user_id', 'id_shift', 'minggu_mulai', 'minggu_selesai', 'gaji_magang_saat_itu']);
        });
    }
};
