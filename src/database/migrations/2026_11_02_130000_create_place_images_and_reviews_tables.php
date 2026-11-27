<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('place_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('place_id')->constrained()->restrictOnDelete();
            $table->string('path')->unique();
            $table->string('mime_type', 30);
            $table->unsignedInteger('size');
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['place_id', 'sort_order']);
        });
        Schema::create('place_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('place_id')->constrained()->restrictOnDelete();
            $table->foreignId('reviewed_by')->constrained('users')->restrictOnDelete();
            $table->enum('decision', ['approved', 'rejected']);
            $table->text('reason')->nullable();
            $table->timestamp('created_at');
            $table->index(['place_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('place_reviews');
        Schema::dropIfExists('place_images');
    }
};
