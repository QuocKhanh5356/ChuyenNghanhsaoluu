<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('places', function (Blueprint $table) {
            $table->id();

            $table->foreignId('category_id')
                ->constrained('categories')
                ->restrictOnDelete();

            $table->foreignId('submitted_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('name', 200);
            $table->string('address', 500);
            $table->text('description')->nullable();

            $table->decimal('latitude', 9, 6);
            $table->decimal('longitude', 9, 6);

            $table->enum('status', [
                'pending',
                'approved',
                'rejected',
            ])->default('pending');

            $table->boolean('is_public')->default(false);

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(
                ['status', 'is_public', 'deleted_at', 'category_id'],
                'places_public_lookup_index'
            );

            $table->index(
                ['submitted_by', 'status'],
                'places_owner_status_index'
            );
        });

        // SQLite test fixture: MySQL ALTER TABLE CHECK statements are not executed here.
        // Production migrations and MySQL constraints remain unchanged.
    }

    public function down(): void
    {
        Schema::dropIfExists('places');
    }
};