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
        if (!Schema::hasTable('kehadiran')) {
            Schema::create('kehadiran', function (Blueprint $table) {
                $table->id('id');
                $table->foreignId('user_id')
                    ->constrained('users')
                    ->onDelete('cascade');
                $table->date('tanggal');
                $table->unsignedBigInteger('id_generate')->nullable()->index();
                $table->time('waktu_masuk')->nullable();
                $table->enum('status', ['hadir', 'izin', 'sakit', 'alpha'])->default('hadir');
                $table->text('ket')->nullable();
                $table->string('file_bukti')->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kehadiran');
    }
};
