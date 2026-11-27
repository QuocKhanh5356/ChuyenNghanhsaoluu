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
        Schema::table('dia_diem', function (Blueprint $table) {
            $table->string('source_provider', 40)->nullable();
            $table->string('source_id', 120)->nullable();
            $table->string('source_url', 1000)->nullable();
            $table->timestamp('source_imported_at')->nullable();
            $table->unique(['source_provider', 'source_id'], 'dia_diem_source_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dia_diem', function (Blueprint $table) {
            $table->dropUnique('dia_diem_source_unique');
            $table->dropColumn(['source_provider', 'source_id', 'source_url', 'source_imported_at']);
        });
    }
};
