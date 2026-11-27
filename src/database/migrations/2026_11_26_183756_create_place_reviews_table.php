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
        Schema::create('danh_gia_dia_diem', function (Blueprint $table) {
            $table->id();
            $table->foreignId('place_id')->constrained('dia_diem')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('nguoi_dung')->nullOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestamps();
            $table->unique(['place_id', 'user_id']);
            $table->index(['place_id', 'updated_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('danh_gia_dia_diem');
    }
};
