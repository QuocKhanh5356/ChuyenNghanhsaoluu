<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

abstract class AuthTestCase extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        // Chặn chạy test nếu cấu hình cache/.env vô tình trỏ đến MySQL thật.
        if (config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:') {
            throw new RuntimeException('Auth tests require SQLite :memory:. Run with phpunit.auth.xml after config:clear.');
        }
    }

    protected function migrateFreshUsing(): array
    {
        // Trang admin có số liệu danh mục/địa điểm; fixture SQLite phục vụ test, không thay migration MySQL.
        return ['--path' => [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/2026_10_10_090237_add_role_and_is_active_to_users_table.php',
            'database/migrations/2026_10_10_090245_create_categories_table.php',
            'tests/Fixtures/migrations/2026_10_25_000001_create_places_for_sqlite_test.php',
            'database/migrations/2026_11_02_130000_create_place_images_and_reviews_tables.php',
            'database/migrations/2026_11_02_160000_add_auth_version_to_users_table.php',
            'database/migrations/2026_11_11_230000_finalize_moderation_and_image_constraints.php',
            'database/migrations/2026_11_16_040000_rename_tables_to_vietnamese.php',
            'database/migrations/2026_11_16_050000_create_saved_places_table.php',
            'database/migrations/2026_11_16_060000_add_map_source_to_places_table.php',
            'database/migrations/2026_11_16_070000_add_avatar_path_to_users_table.php',
            'database/migrations/2026_11_24_175629_add_verified_details_to_places_table.php',
            'database/migrations/2026_11_26_072340_add_avatar_to_categories_table.php',
            'database/migrations/2026_11_26_132208_allow_deleted_account_references.php',
            'database/migrations/2026_11_26_183756_create_place_reviews_table.php',
        ]];
    }
}
