<?php

namespace Tests\Feature\Accounts;

use App\Models\Category;
use App\Models\Place;
use App\Models\User;
use App\Services\DatabaseAuditService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class DatabaseAuditTest extends AccountTestCase
{
    private function auditResult(bool $files = false): array
    {
        return app(DatabaseAuditService::class)->inspect($files);
    }

    private function checks(array $result): array
    {
        return array_column($result['checks'], 'status', 'key');
    }

    private function point(array $changes = []): Place
    {
        $category = Category::create(['name' => 'Kiểm thử', 'slug' => 'kiem-thu-'.Category::count(), 'is_active' => true]);

        return Place::forceCreate(array_merge(['name' => 'Điểm kiểm thử', 'address' => 'Địa chỉ kiểm thử', 'latitude' => 9.934, 'longitude' => 106.345,
            'category_id' => $category->id, 'submitted_by' => $this->target->id, 'status' => 'pending', 'is_public' => false], $changes));
    }

    public function test_valid_schema_and_data_pass_with_mysql_checks_explicitly_skipped(): void
    {
        $this->point();
        $result = $this->auditResult();
        $this->assertTrue($result['ok'], json_encode($result));
        $this->assertTrue($result['readonly']);
        $this->assertFalse($result['mysql_specific_checked']);
        $this->assertSame('skip', $this->checks($result)['mysql_engine_charset_checks']);
        $this->assertSame('pass', $this->checks($result)['fk.dia_diem.submitted_by']);
    }

    public function test_audit_issues_only_read_queries_and_does_not_change_rows(): void
    {
        $this->point();
        $before = DB::table('nguoi_dung')->get()->toJson().DB::table('dia_diem')->get()->toJson();
        DB::enableQueryLog();
        DB::flushQueryLog();
        $result = $this->auditResult();
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $this->assertTrue($result['ok']);
        $writes = array_values(array_filter($queries, fn ($query) => preg_match('/^\s*(insert|update|delete|alter|drop|create|replace|truncate)\b/i', $query['query'])));
        $this->assertSame([], $writes);
        $this->assertSame($before, DB::table('nguoi_dung')->get()->toJson().DB::table('dia_diem')->get()->toJson());
    }

    public function test_missing_table_and_auth_version_column_are_reported_without_dependent_queries(): void
    {
        Schema::drop('nhat_ky_duyet');
        $result = $this->auditResult();
        $this->assertFalse($result['ok']);
        $this->assertSame('fail', $this->checks($result)['table.nhat_ky_duyet']);
        $this->assertSame('skip', $this->checks($result)['dependent_checks']);
        Schema::table('nguoi_dung', fn (Blueprint $table) => $table->dropColumn('auth_version'));
        $this->assertSame('fail', $this->checks($this->auditResult())['columns.nguoi_dung']);
    }

    public function test_missing_lookup_index_is_reported(): void
    {
        Schema::table('dia_diem', fn (Blueprint $table) => $table->dropIndex('places_public_lookup_index'));
        $this->assertSame('fail', $this->checks($this->auditResult())['index.dia_diem.status_is_public_deleted_at_category_id']);
    }

    public function test_invalid_place_states_coordinates_and_rejection_reason_are_reported(): void
    {
        $this->point(['status' => 'pending', 'is_public' => true, 'latitude' => 95]);
        $this->point(['status' => 'rejected', 'rejection_reason' => '   ']);
        $checks = $this->checks($this->auditResult());
        foreach (['places.public_approval', 'places.coordinates', 'places.rejection_reason'] as $key) {
            $this->assertSame('fail', $checks[$key]);
        }
    }

    public function test_duplicate_normalized_emails_and_no_active_admin_are_reported(): void
    {
        User::factory()->create(['email' => 'TARGET@example.test']);
        $this->admin->forceFill(['is_active' => false])->save();
        $checks = $this->checks($this->auditResult());
        $this->assertSame('fail', $checks['users.duplicate_normalized_email']);
        $this->assertSame('fail', $checks['users.active_admin']);
    }

    public function test_invalid_image_metadata_and_missing_files_are_reported(): void
    {
        Storage::fake('place_images');
        $place = $this->point();
        $image = $place->images()->create(['path' => $place->id.'/00000000-0000-4000-8000-000000000000.jpg', 'mime_type' => 'image/jpeg', 'size' => 12, 'sort_order' => 0]);
        $this->assertSame('fail', $this->checks($this->auditResult(true))['image_files']);
        Storage::disk('place_images')->put($image->path, 'test-content');
        $this->assertSame('pass', $this->checks($this->auditResult(true))['image_files']);
        $image->update(['path' => '../private/file', 'mime_type' => 'image/svg+xml', 'size' => 2097153, 'sort_order' => 4]);
        $checks = $this->checks($this->auditResult(true));
        foreach (['images.path', 'images.mime', 'images.size', 'images.sort_order', 'image_files'] as $key) {
            $this->assertSame('fail', $checks[$key]);
        }
    }

    public function test_review_rejection_requires_reason_in_audit(): void
    {
        $place = $this->point();
        $place->moderationLogs()->create(['reviewed_by' => $this->admin->id, 'decision' => 'rejected', 'reason' => null, 'created_at' => now()]);
        $this->assertSame('fail', $this->checks($this->auditResult())['moderation_logs.rejection_reason']);
    }

    public function test_command_json_is_readonly_and_contains_no_account_credentials(): void
    {
        $this->artisan('app:audit-database', ['--json' => true])->assertExitCode(0);
        $result = app(DatabaseAuditService::class)->inspect();
        $json = json_encode($result);
        foreach ([$this->admin->email, $this->target->email, $this->target->password, $this->target->remember_token] as $secret) {
            $this->assertStringNotContainsString($secret, $json);
        }
        $this->artisan('app:audit-database', ['--require-mysql' => true, '--json' => true])->assertExitCode(1);
    }
}
