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
        foreach ($this->tables() as $old => $new) {
            if (Schema::hasTable($old) && ! Schema::hasTable($new)) {
                Schema::rename($old, $new);
            }
        }
        if (Schema::hasIndex('anh_dia_diem', 'place_images_place_id_sort_order_index')) {
            Schema::table('anh_dia_diem', fn (Blueprint $table) => $table->dropIndex('place_images_place_id_sort_order_index'));
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('anh_dia_diem') && ! Schema::hasIndex('anh_dia_diem', 'place_images_place_id_sort_order_index')) {
            Schema::table('anh_dia_diem', fn (Blueprint $table) => $table->index(['place_id', 'sort_order'], 'place_images_place_id_sort_order_index'));
        }
        foreach (array_reverse($this->tables(), true) as $old => $new) {
            if (Schema::hasTable($new) && ! Schema::hasTable($old)) {
                Schema::rename($new, $old);
            }
        }
    }

    private function tables(): array
    {
        return [
            'users' => 'nguoi_dung', 'categories' => 'loai_tien_ich', 'places' => 'dia_diem',
            'place_images' => 'anh_dia_diem', 'moderation_logs' => 'nhat_ky_duyet',
            'sessions' => 'phien_dang_nhap', 'password_reset_tokens' => 'ma_dat_lai_mat_khau',
            'cache' => 'bo_nho_dem', 'cache_locks' => 'khoa_bo_nho_dem',
            'jobs' => 'cong_viec', 'job_batches' => 'lo_cong_viec', 'failed_jobs' => 'cong_viec_loi',
        ];
    }
};
