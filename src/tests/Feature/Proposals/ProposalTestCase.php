<?php

namespace Tests\Feature\Proposals;

use App\Models\Category;
use App\Models\Place;
use App\Models\User;
use App\Support\AdminRecordVersion;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\PublicPlaces\PublicPlacesTestCase;

abstract class ProposalTestCase extends PublicPlacesTestCase
{
    protected User $user;

    protected User $other;

    protected User $admin;

    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('place_images');
        $this->user = User::factory()->create();
        $this->other = User::factory()->create();
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->category = Category::create(['name' => 'Nhà thuốc', 'slug' => 'nha-thuoc', 'is_active' => true]);
    }

    protected function data(array $changes = []): array
    {
        return array_merge(['name' => '[MINH HỌA] Điểm đề xuất', 'address' => 'Địa chỉ kiểm thử',
            'description' => 'Mô tả kiểm thử', 'category_id' => $this->category->id,
            'latitude' => 9.934, 'longitude' => 106.345], $changes);
    }

    protected function proposal(bool $withImage = false): Place
    {
        $data = $this->data();
        if ($withImage) {
            $data['images'] = [UploadedFile::fake()->image('dia-diem.jpg', 100, 100)];
        }
        $this->actingAs($this->user)->post('/proposals', $data)->assertSessionHasNoErrors()->assertRedirect();

        return Place::latest('id')->firstOrFail();
    }

    protected function decision(Place $place, array $changes = []): array
    {
        return array_merge(['revision' => AdminRecordVersion::token($place->fresh()), 'decision' => 'approve', 'is_public' => true], $changes);
    }
}
