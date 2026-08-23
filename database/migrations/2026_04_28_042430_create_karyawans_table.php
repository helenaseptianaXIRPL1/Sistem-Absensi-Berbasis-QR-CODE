<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('karyawan')) {
            Schema::create('karyawan', function (Blueprint $table) {
                $table->id('id_karyawan');
                $table->string('nik')->unique();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->foreignId('id_jabatan')->nullable()->constrained('jabatans', 'id_jabatan')->nullOnDelete();
                $table->foreignId('id_departemen')->nullable()->constrained('departemens', 'id_departemen')->nullOnDelete();
                $table->string('nohp');
                $table->string('tgl_bergabung');
                $table->enum('status', ['aktif', 'nonaktif']);
                $table->integer('total_gaji');

                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('karyawan');
    }
};
