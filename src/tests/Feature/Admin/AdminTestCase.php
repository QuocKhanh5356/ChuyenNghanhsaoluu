<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Place;
use App\Models\User;
use App\Support\AdminRecordVersion;
use Illuminate\Database\Eloquent\Model;
use Tests\Feature\PublicPlaces\PublicPlacesTestCase;

abstract class AdminTestCase extends PublicPlacesTestCase
{
    protected User $admin;

    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->category = Category::create(['name' => 'Trạm xăng', 'slug' => 'tram-xang', 'is_active' => true]);
    }

    protected function version(Model $model): string
    {
        return AdminRecordVersion::token($model->fresh());
    }

    protected function point(array $changes = []): Place
    {
        return Place::forceCreate(array_merge([
            'name' => '[MINH HỌA] Điểm thử quản trị', 'category_id' => $this->category->id,
            'address' => 'Địa chỉ thử nghiệm, không phải thông tin thực tế',
            'description' => 'Mô tả kiểm thử', 'latitude' => 9.934, 'longitude' => 106.345,
            'status' => 'approved', 'is_public' => true, 'submitted_by' => $this->admin->id,
            'reviewed_by' => $this->admin->id, 'reviewed_at' => now(),
        ], $changes));
    }

    protected function pointData(array $changes = []): array
    {
        return array_merge([
            'name' => '[MINH HỌA] Điểm mới', 'category_id' => $this->category->id,
            'address' => 'Địa chỉ thử nghiệm', 'description' => 'Mô tả cập nhật',
            'latitude' => 9.935, 'longitude' => 106.346, 'is_public' => true,
        ], $changes);
    }
}
