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
        foreach (['dia_diem' => 'submitted_by', 'nhat_ky_duyet' => 'reviewed_by'] as $name => $column) {
            if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                foreach (Schema::getForeignKeys($name) as $foreign) {
                    if ($foreign['columns'] === [$column]) {
                        Schema::table($name, fn (Blueprint $table) => $table->dropForeign($foreign['name']));
                    }
                }
            }
            Schema::table($name, fn (Blueprint $table) => $table->unsignedBigInteger($column)->nullable()->change());
            if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                Schema::table($name, fn (Blueprint $table) => $table->foreign($column)->references('id')->on('nguoi_dung')->nullOnDelete());
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        throw new RuntimeException('Không thể khôi phục liên kết đến tài khoản đã xóa.');
    }
};
