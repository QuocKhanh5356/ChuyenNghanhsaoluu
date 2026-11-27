<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $categoryTable = Schema::hasTable('loai_tien_ich') ? 'loai_tien_ich' : 'categories';
            $placeTable = Schema::hasTable('dia_diem') ? 'dia_diem' : 'places';
            $names = [
                'dich-vu-cong-cong' => ['Dịch vụ công cộng', 'Cho thuê ô tô'],
                'diem-uong-nuoc' => ['Điểm uống nước', 'Bãi đỗ xe'],
                'nha-thuoc' => ['Nhà thuốc', 'Hiệu thuốc'],
            ];
            foreach ($names as $slug => [$oldName, $newName]) {
                DB::table($categoryTable)->where('slug', $slug)->where('name', $oldName)
                    ->update(['name' => $newName, 'updated_at' => now()]);
            }

            $source = DB::table($categoryTable)->where('slug', 'diem-sua-xe')->lockForUpdate()->first();
            if ($source === null) {
                return;
            }
            $target = DB::table($categoryTable)->where('slug', 'rua-xe-o-to')->lockForUpdate()->first();
            if ($target === null) {
                DB::table($categoryTable)->where('id', $source->id)
                    ->update(['name' => 'Rửa xe ô tô', 'slug' => 'rua-xe-o-to', 'updated_at' => now()]);

                return;
            }

            DB::table($placeTable)->where('category_id', $source->id)
                ->update(['category_id' => $target->id, 'updated_at' => now()]);
            DB::table($categoryTable)->where('id', $source->id)->delete();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Không tự động hoàn tác việc gộp danh mục vì không thể xác định lại danh mục cũ của từng địa điểm. Hãy khôi phục từ bản sao lưu nếu cần.');
    }
};
