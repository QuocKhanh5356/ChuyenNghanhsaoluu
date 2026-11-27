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
            $table->json('thong_tin_bo_sung')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dia_diem', function (Blueprint $table) {
            $table->dropColumn('thong_tin_bo_sung');
        });
    }
};
