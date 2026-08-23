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
        Schema::table('generate', function (Blueprint $table) {
            // Add qr_image field if not exists
            if (!Schema::hasColumn('generate', 'qr_image')) {
                $table->text('qr_image')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('generate', function (Blueprint $table) {
            $table->dropColumn('qr_image');
        });
    }
};
