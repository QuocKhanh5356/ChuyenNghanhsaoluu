<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $logTable = Schema::hasTable('moderation_logs')
            ? 'moderation_logs'
            : (Schema::hasTable('place_reviews') ? 'place_reviews' : null);

        if ($logTable === null) {
            throw new \RuntimeException('Thiếu bảng moderation_logs/place_reviews. Hãy kiểm tra migrate:status trước khi chạy migration này.');
        }

        // Kiểm tra dữ liệu trước mọi thay đổi schema. Migration không tự sửa/xóa dữ liệu lỗi.
        $duplicateImageOrder = DB::table('place_images')
            ->select(['place_id', 'sort_order'])
            ->groupBy('place_id', 'sort_order')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicateImageOrder) {
            throw new \RuntimeException('place_images đang có sort_order trùng trong cùng một địa điểm. Chạy app:audit-database và xử lý dữ liệu trước.');
        }

        $invalidImage = DB::table('place_images')
            ->whereNotIn('mime_type', ['image/jpeg', 'image/png', 'image/webp'])
            ->orWhere('size', '<=', 0)
            ->orWhere('size', '>', 2097152)
            ->orWhereNotBetween('sort_order', [0, 2])
            ->exists();

        if ($invalidImage) {
            throw new \RuntimeException('place_images có dữ liệu vượt giới hạn MIME/dung lượng/thứ tự. Chạy app:audit-database trước khi tiếp tục.');
        }

        $invalidRejectedLog = DB::table($logTable)
            ->where('decision', 'rejected')
            ->where(fn ($query) => $query->whereNull('reason')->orWhereRaw("TRIM(reason) = ''"))
            ->exists();

        if ($invalidRejectedLog) {
            throw new \RuntimeException($logTable.' có bản ghi rejected thiếu lý do. Chạy app:audit-database và xử lý dữ liệu trước.');
        }

        if ($logTable === 'place_reviews') {
            Schema::rename('place_reviews', 'moderation_logs');
        }

        Schema::table('place_images', function (Blueprint $table): void {
            $table->unique(['place_id', 'sort_order'], 'place_images_place_sort_unique');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE place_images ADD CONSTRAINT chk_place_images_mime CHECK (mime_type IN ('image/jpeg','image/png','image/webp'))");
            DB::statement('ALTER TABLE place_images ADD CONSTRAINT chk_place_images_size CHECK (size BETWEEN 1 AND 2097152)');
            DB::statement('ALTER TABLE place_images ADD CONSTRAINT chk_place_images_sort_order CHECK (sort_order BETWEEN 0 AND 2)');
            DB::statement("ALTER TABLE moderation_logs ADD CONSTRAINT chk_moderation_logs_rejection_reason CHECK (decision <> 'rejected' OR (reason IS NOT NULL AND CHAR_LENGTH(TRIM(reason)) > 0))");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE moderation_logs DROP CHECK chk_moderation_logs_rejection_reason');
            DB::statement('ALTER TABLE place_images DROP CHECK chk_place_images_sort_order');
            DB::statement('ALTER TABLE place_images DROP CHECK chk_place_images_size');
            DB::statement('ALTER TABLE place_images DROP CHECK chk_place_images_mime');
        }

        Schema::table('place_images', function (Blueprint $table): void {
            $table->dropUnique('place_images_place_sort_unique');
        });

        if (Schema::hasTable('moderation_logs') && ! Schema::hasTable('place_reviews')) {
            Schema::rename('moderation_logs', 'place_reviews');
        }
    }
};
