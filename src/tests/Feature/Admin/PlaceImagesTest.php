<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Place;
use App\Models\User;
use App\Services\AdminPlaceImagesService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PlaceImagesTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('place_images');
    }

    private function payload(Place $place, array $changes = []): array
    {
        return array_merge([
            'revision' => $this->version($place),
            'image_revision' => AdminPlaceImagesService::version($place),
        ], $changes);
    }

    private function addExistingImages(Place $place, int $count): void
    {
        for ($index = 0; $index < $count; $index++) {
            $file = UploadedFile::fake()->image('existing.png', 80, 60);
            $path = $place->id.'/'.Str::uuid().'.png';
            Storage::disk('place_images')->put($path, file_get_contents($file->getRealPath()));
            $place->images()->create(['path' => $path, 'mime_type' => 'image/png', 'size' => $file->getSize(), 'sort_order' => $index]);
        }
    }

    public function test_admin_uploads_photos_and_both_admin_and_public_views_can_read_them(): void
    {
        $place = $this->point();
        $this->actingAs($this->admin)->post('/admin/places/'.$place->id.'/images', $this->payload($place, [
            'images' => [UploadedFile::fake()->image('front.jpg', 200, 150), UploadedFile::fake()->image('room.png', 200, 150)],
        ]))->assertRedirect(route('admin.places.edit', $place).'#place-photos')->assertSessionHas('status', 'Đã cập nhật ảnh địa điểm.');
        $images = $place->images()->get();
        $this->assertCount(2, $images);
        $this->assertSame([0, 1], $images->pluck('sort_order')->all());
        foreach ($images as $image) {
            Storage::disk('place_images')->assertExists($image->path);
            $this->get(route('place-images.show', $image))->assertOk()->assertHeader('Content-Type', $image->mime_type);
        }
        $this->get(route('admin.places.edit', $place))->assertOk()->assertSee('id="place-photos"', false)->assertSee('Ảnh đại diện')->assertSee('Ảnh bổ sung')->assertSee('Lưu thay đổi');
        $this->get('/admin/categories?category_id='.$this->category->id)->assertOk()->assertSee(route('place-images.show', $images->first()), false);
        $this->assertDatabaseHas('dia_diem', ['id' => $place->id, 'name' => $place->name, 'status' => 'approved', 'is_public' => true]);
        auth('web')->logout();
        $this->get(route('place-images.show', $images->first()))->assertOk();
    }

    public function test_replacing_and_removing_photos_reindexes_the_cover_and_removes_old_files(): void
    {
        $place = $this->point();
        $this->addExistingImages($place, 3);
        $before = $place->images()->get();
        $this->actingAs($this->admin)->post('/admin/places/'.$place->id.'/images', $this->payload($place, [
            'remove_images' => [$before[0]->id, $before[1]->id],
            'images' => [UploadedFile::fake()->image('replacement.png', 100, 100)],
        ]))->assertRedirect();
        $after = $place->images()->get();
        $this->assertCount(2, $after);
        $this->assertSame($before[2]->id, $after[0]->id);
        $this->assertSame([0, 1], $after->pluck('sort_order')->all());
        foreach ($before->take(2) as $removed) {
            Storage::disk('place_images')->assertMissing($removed->path);
            $this->assertDatabaseMissing('anh_dia_diem', ['id' => $removed->id]);
        }
        foreach ($after as $image) {
            Storage::disk('place_images')->assertExists($image->path);
        }
        $this->post('/admin/places/'.$place->id.'/images', $this->payload($place, ['remove_images' => $after->pluck('id')->all()]))->assertRedirect();
        $this->assertSame(0, $place->images()->count());
        $this->assertCount(0, Storage::disk('place_images')->allFiles());
    }

    public function test_combined_limit_and_stale_versions_leave_photos_and_files_unchanged(): void
    {
        $place = $this->point();
        $this->addExistingImages($place, 3);
        $files = Storage::disk('place_images')->allFiles();
        $this->actingAs($this->admin)->postJson('/admin/places/'.$place->id.'/images', $this->payload($place, [
            'images' => [UploadedFile::fake()->image('extra.png')],
        ]))->assertUnprocessable()->assertJsonValidationErrors('images');
        $this->postJson('/admin/places/'.$place->id.'/images', $this->payload($place, [
            'image_revision' => str_repeat('0', 64), 'remove_images' => [$place->images()->first()->id],
        ]))->assertUnprocessable()->assertJsonValidationErrors('images');
        $old = $this->payload($place);
        $place->update(['name' => 'Tên địa điểm đã thay đổi']);
        $this->postJson('/admin/places/'.$place->id.'/images', $old)->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->assertSame(3, $place->images()->count());
        $this->assertSame($files, Storage::disk('place_images')->allFiles());
    }

    public function test_foreign_photos_and_invalid_uploads_are_rejected(): void
    {
        $place = $this->point();
        $other = $this->point();
        $this->addExistingImages($other, 1);
        $this->actingAs($this->admin)->postJson('/admin/places/'.$place->id.'/images', $this->payload($place, [
            'remove_images' => [$other->images()->first()->id],
        ]))->assertUnprocessable()->assertJsonValidationErrors('remove_images.0');
        foreach ([
            UploadedFile::fake()->createWithContent('fake.png', '<?php echo 1;'),
            UploadedFile::fake()->image('large.png')->size(2049),
        ] as $invalid) {
            $this->postJson('/admin/places/'.$place->id.'/images', $this->payload($place, ['images' => [$invalid]]))
                ->assertUnprocessable()->assertJsonValidationErrors('images.0');
        }
        $this->assertSame(0, $place->images()->count());
        $this->assertSame(1, $other->images()->count());
        $this->assertCount(1, Storage::disk('place_images')->allFiles());
    }

    public function test_only_admins_can_update_images_and_hidden_images_stay_private(): void
    {
        $place = $this->point(['status' => 'pending', 'is_public' => false]);
        $url = '/admin/places/'.$place->id.'/images';
        $this->postJson($url, $this->payload($place))->assertUnauthorized();
        $this->actingAs(User::factory()->create())->postJson($url, $this->payload($place))->assertForbidden();
        $this->actingAs($this->admin)->post($url, $this->payload($place, ['images' => [UploadedFile::fake()->image('pending.png')]]))->assertRedirect();
        $photo = $place->images()->first();
        $this->get(route('place-images.show', $photo))->assertOk();
        $this->assertDatabaseHas('dia_diem', ['id' => $place->id, 'status' => 'pending', 'is_public' => false]);
        auth('web')->logout();
        $this->get(route('place-images.show', $photo))->assertNotFound();
    }

    public function test_database_failure_preserves_old_photos_and_cleans_new_uploads(): void
    {
        $place = $this->point();
        $this->addExistingImages($place, 1);
        $old = $place->images()->first();
        DB::unprepared("CREATE TRIGGER photo_failure BEFORE INSERT ON anh_dia_diem BEGIN SELECT RAISE(ABORT, 'photo test failure'); END");
        $this->actingAs($this->admin)->postJson('/admin/places/'.$place->id.'/images', $this->payload($place, [
            'remove_images' => [$old->id],
            'images' => [UploadedFile::fake()->image('replacement.png')],
        ]))->assertServerError();
        $this->assertDatabaseHas('anh_dia_diem', ['id' => $old->id, 'path' => $old->path, 'sort_order' => 0]);
        Storage::disk('place_images')->assertExists($old->path);
        $this->assertCount(1, Storage::disk('place_images')->allFiles());
    }

    public function test_editor_saves_one_avatar_and_three_gallery_images_together_with_information(): void
    {
        $place = $this->point();
        $data = array_merge($this->pointData(), $this->payload($place), [
            'photo_editor' => '1', 'name' => 'Tên đã sửa',
            'return_to' => '/admin/categories?category_id='.$place->category_id,
            'avatar' => UploadedFile::fake()->image('avatar.jpg', 640, 640),
            'images' => [UploadedFile::fake()->image('one.jpg'), UploadedFile::fake()->image('two.jpg'), UploadedFile::fake()->image('three.jpg')],
        ]);
        unset($data['description']);
        $this->actingAs($this->admin)->put(route('admin.places.update', $place), $data)->assertRedirect($data['return_to'])->assertSessionHasNoErrors();
        $place->refresh();
        $this->assertSame('Tên đã sửa', $place->name);
        $this->assertSame('Mô tả kiểm thử', $place->description);
        $this->assertSame([0, 1, 2, 3], $place->images->pluck('sort_order')->all());
        $avatar = $place->images->first();
        $galleryIds = $place->images->skip(1)->pluck('id')->all();
        $this->put(route('admin.places.update', $place), array_merge($this->pointData(), $this->payload($place), [
            'photo_editor' => '1', 'avatar' => UploadedFile::fake()->image('replacement.jpg'),
        ]))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(4, $place->images()->count());
        $this->assertSame($galleryIds, $place->images()->where('sort_order', '>', 0)->pluck('id')->all());
        Storage::disk('place_images')->assertMissing($avatar->path);
        $this->getJson('/api/places/'.$place->id)->assertOk();
    }

    public function test_locked_service_and_failed_information_save_roll_back_photo_replacement(): void
    {
        $place = $this->point();
        $this->addExistingImages($place, 1);
        $old = $place->images()->first();
        $other = Category::create(['name' => 'Khác', 'slug' => 'khac', 'is_active' => true]);
        $this->actingAs($this->admin)->putJson(route('admin.places.update', $place), array_merge($this->pointData(), $this->payload($place), [
            'photo_editor' => '1', 'category_id' => $other->id,
            'avatar' => UploadedFile::fake()->image('replacement.jpg'),
        ]))->assertUnprocessable()->assertJsonValidationErrors('category_id');
        $this->assertSame($this->category->id, $place->fresh()->category_id);
        $this->assertDatabaseHas('anh_dia_diem', ['id' => $old->id, 'sort_order' => 0]);
        Storage::disk('place_images')->assertExists($old->path);
        $this->assertCount(1, Storage::disk('place_images')->allFiles());
    }

    public function test_editor_creates_a_place_with_separate_avatar_and_gallery(): void
    {
        $this->actingAs($this->admin)->post(route('admin.places.store'), array_merge($this->pointData(), [
            'photo_editor' => '1', 'avatar' => UploadedFile::fake()->image('avatar.jpg'),
            'images' => [UploadedFile::fake()->image('supplement.jpg')],
        ]))->assertRedirect()->assertSessionHasNoErrors();
        $place = Place::sole();
        $this->assertSame([0, 1], $place->images->pluck('sort_order')->all());
        $this->assertCount(2, Storage::disk('place_images')->allFiles());
    }

    public function test_editor_rejects_a_fourth_supplement_without_changing_information(): void
    {
        $place = $this->point();
        $this->addExistingImages($place, 3);
        $place->images()->create(['path' => 'example.jpg', 'mime_type' => 'image/jpeg', 'size' => 1, 'sort_order' => 3]);
        $this->actingAs($this->admin)->putJson(route('admin.places.update', $place), array_merge($this->pointData(), $this->payload($place), [
            'photo_editor' => '1', 'images' => [UploadedFile::fake()->image('extra.jpg')],
        ]))->assertUnprocessable()->assertJsonValidationErrors('images');
        $this->assertSame($place->name, $place->fresh()->name);
        $this->assertSame(4, $place->images()->count());
    }

    public function test_permanent_delete_removes_trashed_place_images_reviews_and_saved_links_only_for_that_place(): void
    {
        $place = $this->point();
        $other = $this->point();
        $this->addExistingImages($place, 1);
        $this->addExistingImages($other, 1);
        $image = $place->images()->first();
        $otherImage = $other->images()->first();
        $place->moderationLogs()->create(['reviewed_by' => $this->admin->id, 'decision' => 'approved', 'created_at' => now()]);
        DB::table('dia_diem_da_luu')->insert(['user_id' => $this->admin->id, 'place_id' => $place->id]);
        $place->is_public = false;
        $place->save();
        $place->delete();
        $this->actingAs($this->admin)->delete(route('admin.places.force-destroy', $place), ['revision' => $this->version($place)])
            ->assertRedirect(route('admin.places.index', ['view' => 'trash']));
        $this->assertDatabaseMissing('dia_diem', ['id' => $place->id]);
        $this->assertDatabaseMissing('anh_dia_diem', ['place_id' => $place->id]);
        $this->assertDatabaseMissing('nhat_ky_duyet', ['place_id' => $place->id]);
        $this->assertDatabaseMissing('dia_diem_da_luu', ['place_id' => $place->id]);
        Storage::disk('place_images')->assertMissing($image->path);
        Storage::disk('place_images')->assertExists($otherImage->path);
        $this->assertDatabaseHas('dia_diem', ['id' => $other->id]);
    }

    public function test_permanent_delete_requires_admin_current_version_and_an_already_trashed_place(): void
    {
        $place = $this->point();
        $url = route('admin.places.force-destroy', $place);
        $data = ['revision' => $this->version($place)];
        $this->deleteJson($url, $data)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->deleteJson($url, $data)->assertForbidden();
        $this->actingAs($this->admin)->deleteJson($url, $data)->assertUnprocessable()->assertJsonValidationErrors('place');
        $place->delete();
        $this->deleteJson($url, $data)->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->deleteJson($url, [])->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->assertSoftDeleted('dia_diem', ['id' => $place->id]);
        $this->get(route('admin.places.index', ['view' => 'trash']))->assertOk()->assertSee('Xóa vĩnh viễn')
            ->assertDontSee('Tìm kiếm và lọc')->assertDontSee('data-label="Trạng thái"', false)->assertDontSee('>Trạng thái<', false);
    }

    public function test_failed_permanent_delete_rolls_back_metadata_and_keeps_image_files(): void
    {
        $place = $this->point();
        $this->addExistingImages($place, 1);
        $image = $place->images()->first();
        $place->delete();
        DB::unprepared("CREATE TRIGGER permanent_delete_failure BEFORE DELETE ON dia_diem BEGIN SELECT RAISE(ABORT, 'delete test failure'); END");
        $this->actingAs($this->admin)->deleteJson(route('admin.places.force-destroy', $place), ['revision' => $this->version($place)])->assertServerError();
        $this->assertSoftDeleted('dia_diem', ['id' => $place->id]);
        $this->assertDatabaseHas('anh_dia_diem', ['id' => $image->id]);
        Storage::disk('place_images')->assertExists($image->path);
    }
}
