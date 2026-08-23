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
        // if (!Schema::hasTable('generate')) {
            Schema::create('generate', function (Blueprint $table) {
                $table->id('id_generate');
                $table->string('nama');
                $table->enum ('type', ['static', 'dynamic']); // static/dynamic
                $table->date('tanggal');
                $table->time('start_time');
                $table->time('end_time');
                $table->string('token')->unique();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->integer('radius_meter')->default(50);
                $table->boolean('is_active')->default(true);
                $table->integer('scanned_count')->default(0); // jumlah scan
                $table->timestamp('scanned_at')->nullable(); // waktu scan pertama
                $table->integer('scanned_by')->nullable(); // user yang scan
                $table->timestamps();
            });
        // }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('generate');
    }
};
