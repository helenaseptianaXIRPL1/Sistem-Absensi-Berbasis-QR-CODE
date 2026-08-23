<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('kehadiran') || !Schema::hasTable('generate')) {
            return;
        }

        Schema::table('kehadiran', function (Blueprint $table) {
            // Kalau FK sudah ada, MySQL akan error. Kita skip kalau kolom belum ada.
            if (!Schema::hasColumn('kehadiran', 'id_generate')) {
                return;
            }

            $table->foreign('id_generate')
                ->references('id_generate')
                ->on('generate')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('kehadiran')) {
            return;
        }

        Schema::table('kehadiran', function (Blueprint $table) {
            $table->dropForeign(['id_generate']);
        });
    }
};

