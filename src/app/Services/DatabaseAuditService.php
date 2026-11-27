<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DatabaseAuditService
{
    public const COLUMNS = [
        'nguoi_dung' => ['id', 'name', 'email', 'email_verified_at', 'password', 'remember_token', 'role', 'is_active', 'auth_version', 'created_at', 'updated_at'],
        'loai_tien_ich' => ['id', 'name', 'slug', 'description', 'is_active', 'created_at', 'updated_at'],
        'dia_diem' => ['id', 'category_id', 'submitted_by', 'name', 'address', 'description', 'latitude', 'longitude', 'status', 'is_public', 'reviewed_by', 'reviewed_at', 'rejection_reason', 'created_at', 'updated_at', 'deleted_at'],
        'anh_dia_diem' => ['id', 'place_id', 'path', 'mime_type', 'size', 'sort_order', 'created_at', 'updated_at'],
        'nhat_ky_duyet' => ['id', 'place_id', 'reviewed_by', 'decision', 'reason', 'created_at'],
    ];

    private array $checks = [];

    private function record(string $key, string $status, string $detail): void
    {
        $this->checks[] = compact('key', 'status', 'detail');
    }

    private function expect(string $key, bool $ok, string $detail): void
    {
        $this->record($key, $ok ? 'pass' : 'fail', $detail);
    }

    private function zero(string $key, int $count): void
    {
        $this->expect($key, $count === 0, 'Số vi phạm: '.$count);
    }

    public function inspect(bool $checkFiles = false, bool $requireMysql = false): array
    {
        $this->checks = [];
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $schema = $connection->getSchemaBuilder();
        $this->expect('driver_supported', in_array($driver, ['mysql', 'sqlite'], true), 'Driver: '.$driver);
        if ($requireMysql) {
            $this->expect('mysql_required', $driver === 'mysql', 'Yêu cầu kết nối MySQL của đồ án.');
        }
        $ready = true;
        foreach (self::COLUMNS as $table => $columns) {
            if (! $schema->hasTable($table)) {
                $this->expect('table.'.$table, false, 'Thiếu bảng '.$table.'. Kiểm tra migrate:status.');
                $ready = false;

                continue;
            }
            $missing = array_values(array_diff($columns, $schema->getColumnListing($table)));
            $this->expect('columns.'.$table, $missing === [], $missing === [] ? 'Đủ các cột nghiệp vụ cần thiết.' : 'Thiếu cột: '.implode(', ', $missing));
            if ($missing !== []) {
                $ready = false;
            }
        }
        if ($ready && in_array($driver, ['mysql', 'sqlite'], true)) {
            $this->structure();
            $this->data();
            if ($driver === 'mysql') {
                $this->mysql();
            } else {
                $this->record('mysql_engine_charset_checks', 'skip', 'SQLite không xác nhận engine, charset và CHECK của MySQL.');
            }
            if ($checkFiles) {
                $this->imageFiles();
            } else {
                $this->record('image_files', 'skip', 'Chưa kiểm tra tệp ảnh; thêm --check-files để đọc và đối chiếu.');
            }
        } else {
            $this->record('dependent_checks', 'skip', 'Chưa chạy kiểm tra phụ thuộc khi thiếu bảng/cột hoặc driver chưa được hỗ trợ.');
        }
        $counts = array_count_values(array_column($this->checks, 'status'));

        return ['ok' => ($counts['fail'] ?? 0) === 0, 'driver' => $driver,
            'readonly' => true, 'mysql_specific_checked' => $ready && $driver === 'mysql',
            'summary' => ['pass' => $counts['pass'] ?? 0, 'fail' => $counts['fail'] ?? 0, 'skip' => $counts['skip'] ?? 0],
            'checks' => $this->checks];
    }

    private function structure(): void
    {
        $schema = DB::connection()->getSchemaBuilder();
        foreach (array_keys(self::COLUMNS) as $table) {
            $indexes = $schema->getIndexes($table);
            $this->expect('primary.'.$table, collect($indexes)->contains(fn ($i) => $i['primary'] && $i['columns'] === ['id']), 'Khóa chính id.');
        }
        foreach (['nguoi_dung' => ['email'], 'loai_tien_ich' => ['slug'], 'anh_dia_diem' => ['path']] as $table => $columns) {
            $this->expect('unique.'.$table, collect($schema->getIndexes($table))->contains(fn ($i) => $i['unique'] && $i['columns'] === $columns), 'UNIQUE '.implode(', ', $columns));
        }
        $this->expect('unique.anh_dia_diem.place_sort', collect($schema->getIndexes('anh_dia_diem'))->contains(
            fn ($i) => $i['unique'] && $i['columns'] === ['place_id', 'sort_order']
        ), 'UNIQUE place_id, sort_order để một vị trí ảnh không bị lặp trong cùng địa điểm.');
        foreach ([['dia_diem', ['status', 'is_public', 'deleted_at', 'category_id']], ['dia_diem', ['submitted_by', 'status']], ['anh_dia_diem', ['place_id', 'sort_order']], ['nhat_ky_duyet', ['place_id', 'id']]] as [$table, $columns]) {
            $this->expect('index.'.$table.'.'.implode('_', $columns), collect($schema->getIndexes($table))->contains(fn ($i) => array_slice($i['columns'], 0, count($columns)) === $columns), 'Index phục vụ truy vấn đã triển khai.');
        }
        foreach ($this->relations() as [$table, $column, $parent]) {
            $this->expect('fk.'.$table.'.'.$column, collect($schema->getForeignKeys($table))->contains(fn ($fk) => $fk['columns'] === [$column] && $fk['foreign_table'] === $parent && $fk['foreign_columns'] === ['id'] && $fk['on_delete'] === 'restrict'), 'FK tới '.$parent.'.id, ON DELETE RESTRICT.');
        }
    }

    private function relations(): array
    {
        return [['dia_diem', 'category_id', 'loai_tien_ich'], ['dia_diem', 'submitted_by', 'nguoi_dung'], ['dia_diem', 'reviewed_by', 'nguoi_dung'],
            ['anh_dia_diem', 'place_id', 'dia_diem'], ['nhat_ky_duyet', 'place_id', 'dia_diem'], ['nhat_ky_duyet', 'reviewed_by', 'nguoi_dung']];
    }

    private function data(): void
    {
        foreach ($this->relations() as [$table, $column, $parent]) {
            $count = DB::table($table.' as child')->leftJoin($parent.' as parent', 'child.'.$column, '=', 'parent.id')
                ->whereNotNull('child.'.$column)->whereNull('parent.id')->count();
            $this->zero('orphan.'.$table.'.'.$column, $count);
        }
        $this->zero('users.role', DB::table('nguoi_dung')->where(fn ($q) => $q->whereNull('role')->orWhereNotIn('role', ['user', 'admin']))->count());
        $this->zero('users.active', DB::table('nguoi_dung')->where(fn ($q) => $q->whereNull('is_active')->orWhereNotIn('is_active', [0, 1]))->count());
        $this->zero('users.auth_version', DB::table('nguoi_dung')->whereNull('auth_version')->orWhere('auth_version', '<', 0)->count());
        $this->expect('users.active_admin', DB::table('nguoi_dung')->where('role', 'admin')->where('is_active', true)->exists(), 'Cần có ít nhất một admin hoạt động.');
        $duplicates = DB::table('nguoi_dung')->selectRaw('LOWER(TRIM(email)) AS normalized')->groupBy('normalized')->havingRaw('COUNT(*) > 1');
        $this->zero('users.duplicate_normalized_email', DB::query()->fromSub($duplicates, 'duplicates')->count());
        $this->zero('users.blank_email', DB::table('nguoi_dung')->whereNull('email')->orWhereRaw("TRIM(email) = ''")->count());
        $this->zero('categories.active', DB::table('loai_tien_ich')->whereNull('is_active')->orWhereNotIn('is_active', [0, 1])->count());
        $this->zero('categories.blank_slug', DB::table('loai_tien_ich')->whereNull('slug')->orWhereRaw("TRIM(slug) = ''")->count());
        $this->zero('dia_diem.status', DB::table('dia_diem')->whereNull('status')->orWhereNotIn('status', ['pending', 'approved', 'rejected'])->count());
        $this->zero('places.public_flag', DB::table('dia_diem')->whereNull('is_public')->orWhereNotIn('is_public', [0, 1])->count());
        $this->zero('places.coordinates', DB::table('dia_diem')->whereNull('latitude')->orWhereNull('longitude')->orWhereNotBetween('latitude', [-90, 90])->orWhereNotBetween('longitude', [-180, 180])->count());
        $this->zero('places.public_approval', DB::table('dia_diem')->where('is_public', true)->where('status', '<>', 'approved')->count());
        $this->zero('places.rejection_reason', DB::table('dia_diem')->where('status', 'rejected')->where(fn ($q) => $q->whereNull('rejection_reason')->orWhereRaw("TRIM(rejection_reason) = ''"))->count());
        $this->zero('images.mime', DB::table('anh_dia_diem')->whereNotIn('mime_type', ['image/jpeg', 'image/png', 'image/webp'])->count());
        $this->zero('images.size', DB::table('anh_dia_diem')->where('size', '<=', 0)->orWhere('size', '>', 2097152)->count());
        $this->zero('images.sort_order', DB::table('anh_dia_diem')->whereNotBetween('sort_order', [0, 2])->count());
        $duplicateOrder = DB::table('anh_dia_diem')->select(['place_id', 'sort_order'])->groupBy('place_id', 'sort_order')->havingRaw('COUNT(*) > 1');
        $this->zero('images.duplicate_sort_order', DB::query()->fromSub($duplicateOrder, 'duplicates')->count());
        $groups = DB::table('anh_dia_diem')->select('place_id')->groupBy('place_id')->havingRaw('COUNT(*) > 3');
        $this->zero('images.count_per_place', DB::query()->fromSub($groups, 'excess')->count());
        $badPaths = 0;
        DB::table('anh_dia_diem')->select(['id', 'place_id', 'path'])->orderBy('id')->chunkById(200, function ($rows) use (&$badPaths): void {
            foreach ($rows as $row) {
                if (! preg_match('#^'.preg_quote((string) $row->place_id, '#').'/[a-f0-9-]{36}\.(jpg|png|webp)$#D', $row->path)) {
                    $badPaths++;
                }
            }
        });
        $this->zero('images.path', $badPaths);
        $this->zero('moderation_logs.decision', DB::table('nhat_ky_duyet')->whereNotIn('decision', ['approved', 'rejected'])->count());
        $this->zero('moderation_logs.rejection_reason', DB::table('nhat_ky_duyet')->where('decision', 'rejected')->where(fn ($q) => $q->whereNull('reason')->orWhereRaw("TRIM(reason) = ''"))->count());
    }

    private function mysql(): void
    {
        $tables = array_keys(self::COLUMNS);
        $marks = implode(',', array_fill(0, count($tables), '?'));
        $rows = DB::select('SELECT TABLE_NAME AS table_name, ENGINE AS engine, TABLE_COLLATION AS table_collation FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('.$marks.')', $tables);
        foreach ($rows as $row) {
            $this->expect('mysql.engine.'.$row->table_name, strtolower((string) $row->engine) === 'innodb', 'Yêu cầu InnoDB cho transaction và khóa ngoại.');
            $this->expect('mysql.charset.'.$row->table_name, str_starts_with(strtolower((string) $row->table_collation), 'utf8mb4_'), 'Yêu cầu charset utf8mb4 cho văn bản tiếng Việt.');
        }
        $this->expect('mysql.table_metadata', count($rows) === count($tables), 'Đọc được metadata cho đủ 5 bảng.');
        $textColumns = DB::select('SELECT TABLE_NAME AS table_name, SUM(CASE WHEN CHARACTER_SET_NAME <> ? THEN 1 ELSE 0 END) AS invalid_count FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('.$marks.') AND CHARACTER_SET_NAME IS NOT NULL GROUP BY TABLE_NAME', array_merge(['utf8mb4'], $tables));
        foreach ($textColumns as $row) {
            $this->zero('mysql.text_charset.'.$row->table_name, (int) $row->invalid_count);
        }

        foreach ([
            'dia_diem' => ['chk_places_latitude', 'chk_places_longitude', 'chk_places_public', 'chk_places_rejection_reason'],
            'anh_dia_diem' => ['chk_place_images_mime', 'chk_place_images_size', 'chk_place_images_sort_order'],
            'nhat_ky_duyet' => ['chk_moderation_logs_rejection_reason'],
        ] as $table => $names) {
            $checks = DB::select("SELECT CONSTRAINT_NAME AS name, ENFORCED AS enforced FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_TYPE = 'CHECK'", [$table]);
            foreach ($names as $name) {
                $this->expect('mysql.check.'.$name, collect($checks)->contains(fn ($row) => $row->name === $name && strtoupper($row->enforced) === 'YES'), 'CHECK tồn tại và được ENFORCED.');
            }
        }
    }

    private function imageFiles(): void
    {
        $disk = Storage::disk('place_images');
        $missing = 0;
        DB::table('anh_dia_diem')->select(['id', 'place_id', 'path', 'size'])->orderBy('id')->chunkById(200, function ($rows) use ($disk, &$missing): void {
            foreach ($rows as $row) {
                // Không đọc đường dẫn không hợp lệ, kể cả khi DB bị chỉnh thủ công.
                if (! preg_match('#^'.preg_quote((string) $row->place_id, '#').'/[a-f0-9-]{36}\.(jpg|png|webp)$#D', $row->path)
                    || ! $disk->exists($row->path) || $disk->size($row->path) !== (int) $row->size) {
                    $missing++;
                }
            }
        });
        $this->zero('image_files', $missing);
    }
}
