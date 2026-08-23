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
            // Add scanned_count if not exists
            if (!Schema::hasColumn('generate', 'scanned_count')) {
                $table->integer('scanned_count')->default(0);
            }
            
            // Add scanned_at if not exists
            if (!Schema::hasColumn('generate', 'scanned_at')) {
                $table->timestamp('scanned_at')->nullable();
            }
            
            // Add scanned_by if not exists
            if (!Schema::hasColumn('generate', 'scanned_by')) {
                $table->integer('scanned_by')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('generate', function (Blueprint $table) {
            $table->dropColumn(['scanned_count', 'scanned_at', 'scanned_by']);
        });
    }
};
