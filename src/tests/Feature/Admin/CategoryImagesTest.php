<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CategoryImagesTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('category_images');
    }

    public function test_new_service_defaults_active_and_avatar_is_shared_with_public_categories_and_places(): void
    {
        $this->actingAs($this->admin)->post('/admin/categories', [
            'name' => 'Dịch vụ mới', 'avatar' => UploadedFile::fake()->image('service.png', 640, 640),
        ])->assertRedirect(route('admin.categories.index'))->assertSessionHasNoErrors();
        $category = Category::where('slug', 'dich-vu-moi')->sole();
        $this->assertTrue($category->is_active);
        Storage::disk('category_images')->assertExists($category->avatar_path);
        $this->get($category->imageUrl())->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get('/admin/categories')->assertOk()->assertSee(e($category->imageUrl()), false);
        $place = $this->point(['category_id' => $category->id]);
        auth('web')->logout();
        $this->getJson('/api/categories')->assertOk()->assertJsonFragment(['slug' => $category->slug, 'icon_url' => $category->imageUrl()])->assertDontSee('avatar_path');
        $this->getJson('/api/places/'.$place->id)->assertOk()->assertJsonPath('data.category.icon_url', $category->imageUrl());
        $this->get($category->imageUrl())->assertOk();
    }

    public function test_replacing_avatar_changes_shared_url_and_preserves_existing_service_state_and_description(): void
    {
        $this->category->update(['is_active' => false, 'description' => 'Nội dung cũ']);
        $this->actingAs($this->admin);
        $url = route('admin.categories.update', $this->category);
        $payload = fn () => ['name' => $this->category->name, 'slug' => $this->category->slug, 'revision' => $this->version($this->category), 'avatar' => UploadedFile::fake()->image('avatar.jpg')];
        $this->put($url, $payload())->assertRedirect()->assertSessionHasNoErrors();
        $old = $this->category->fresh()->imageUrl();
        $oldPath = $this->category->fresh()->avatar_path;
        $this->put($url, $payload())->assertRedirect()->assertSessionHasNoErrors();
        $category = $this->category->fresh();
        $this->assertNotSame($old, $category->imageUrl());
        $this->assertFalse($category->is_active);
        $this->assertSame('Nội dung cũ', $category->description);
        Storage::disk('category_images')->assertMissing($oldPath);
        $this->get($category->imageUrl())->assertOk();
        auth('web')->logout();
        $this->get($category->imageUrl())->assertNotFound();
    }

    public function test_invalid_image_and_stale_edit_do_not_write_files_or_change_category(): void
    {
        $this->actingAs($this->admin);
        $data = ['name' => 'Tên mới', 'slug' => $this->category->slug, 'revision' => $this->version($this->category)];
        $url = route('admin.categories.update', $this->category);
        foreach ([UploadedFile::fake()->createWithContent('bad.png', '<?php echo 1;'), UploadedFile::fake()->image('large.png')->size(2049)] as $file) {
            $this->putJson($url, array_merge($data, ['avatar' => $file]))->assertUnprocessable()->assertJsonValidationErrors('avatar');
        }
        $this->category->update(['name' => 'Đã đổi']);
        $this->putJson($url, array_merge($data, ['avatar' => UploadedFile::fake()->image('valid.png')]))->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->assertCount(0, Storage::disk('category_images')->allFiles());
        $this->assertSame('Đã đổi', $this->category->fresh()->name);
    }

    public function test_database_failure_cleans_new_image_and_preserves_old_category(): void
    {
        DB::unprepared("CREATE TRIGGER category_photo_failure BEFORE UPDATE ON loai_tien_ich WHEN NEW.avatar_path IS NOT NULL BEGIN SELECT RAISE(ABORT, 'image failure'); END");
        $this->actingAs($this->admin)->putJson(route('admin.categories.update', $this->category), [
            'name' => 'Không được lưu', 'slug' => $this->category->slug, 'revision' => $this->version($this->category),
            'avatar' => UploadedFile::fake()->image('valid.png'),
        ])->assertServerError();
        $this->assertCount(0, Storage::disk('category_images')->allFiles());
        $this->assertSame($this->category->name, $this->category->fresh()->name);
        $this->assertNull($this->category->fresh()->avatar_path);
    }

    public function test_service_form_omits_description_and_active_controls_and_shows_avatar_editor(): void
    {
        $this->actingAs($this->admin)->get(route('admin.categories.edit', $this->category))->assertOk()
            ->assertSee('Ảnh đại diện dịch vụ')->assertSee('Chỉnh góc')
            ->assertDontSee('name="description"', false)->assertDontSee('name="is_active"', false);
    }
}
