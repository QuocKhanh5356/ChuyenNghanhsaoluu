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
        Schema::table('loai_tien_ich', function (Blueprint $table) {
            $table->string('avatar_path')->nullable();
            $table->string('avatar_mime_type', 32)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loai_tien_ich', function (Blueprint $table) {
            $table->dropColumn(['avatar_path', 'avatar_mime_type']);
        });
    }
};
