<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AvatarTest extends AuthTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('avatars');
    }

    public function test_avatar_requires_authentication(): void
    {
        $this->getJson('/account/avatar')->assertUnauthorized();
        $this->postJson('/account/avatar')->assertUnauthorized();
    }

    public function test_avatar_is_saved_as_private_png_and_displayed_on_account_and_header(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user)->postJson('/account/avatar', [
            'avatar' => UploadedFile::fake()->image('photo.jpg', 300, 200), 'user_id' => $other->id,
        ])->assertOk()->assertJsonStructure(['url', 'message']);
        $path = $user->fresh()->avatar_path;
        $this->assertMatchesRegularExpression('/^[a-f0-9-]{36}\.png$/', $path);
        Storage::disk('avatars')->assertExists($path);
        $info = getimagesizefromstring(Storage::disk('avatars')->get($path));
        $this->assertSame([512, 512, 'image/png'], [$info[0], $info[1], $info['mime']]);
        $this->assertNull($other->fresh()->avatar_path);
        $this->actingAs($user->fresh());
        $this->get('/account')->assertOk()->assertSee('/account/avatar?v=', false);
        $this->get('/')->assertOk()->assertSee('/account/avatar?v=', false);
        $response = $this->get('/account/avatar');
        $response->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_another_account_cannot_read_someone_elses_avatar(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/account/avatar', ['avatar' => UploadedFile::fake()->image('a.png', 100, 100)])->assertOk();
        $other = User::factory()->create();
        $this->actingAs($other)->get('/account/avatar?user_id='.$user->id)->assertNotFound();
    }

    public function test_replacing_avatar_removes_only_the_previous_image(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/account/avatar', ['avatar' => UploadedFile::fake()->image('a.png', 100, 100)])->assertOk();
        $old = $user->fresh()->avatar_path;
        $this->postJson('/account/avatar', ['avatar' => UploadedFile::fake()->image('b.png', 100, 100)])->assertOk();
        Storage::disk('avatars')->assertMissing($old);
        Storage::disk('avatars')->assertExists($user->fresh()->avatar_path);
        $this->assertCount(1, Storage::disk('avatars')->allFiles());
    }

    public function test_invalid_avatar_files_are_rejected_without_changing_account(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        foreach ([
            UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'),
            UploadedFile::fake()->createWithContent('fake.png', '<?php echo 1;'),
            UploadedFile::fake()->image('large.png', 100, 100)->size(2049),
            UploadedFile::fake()->image('tiny.png', 10, 10),
            UploadedFile::fake()->image('wide.png', 4097, 70),
        ] as $file) {
            $this->postJson('/account/avatar', ['avatar' => $file])->assertUnprocessable()->assertJsonValidationErrors('avatar');
        }
        $this->assertNull($user->fresh()->avatar_path);
        $this->assertCount(0, Storage::disk('avatars')->allFiles());
    }

    public function test_failed_database_update_preserves_the_old_avatar_and_cleans_new_file(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/account/avatar', ['avatar' => UploadedFile::fake()->image('old.png', 100, 100)])->assertOk();
        $old = $user->fresh()->avatar_path;
        DB::unprepared("CREATE TRIGGER avatar_failure BEFORE UPDATE OF avatar_path ON nguoi_dung BEGIN SELECT RAISE(ABORT, 'avatar test failure'); END");
        $this->postJson('/account/avatar', ['avatar' => UploadedFile::fake()->image('new.png', 100, 100)])->assertServerError();
        $this->assertSame($old, $user->fresh()->avatar_path);
        Storage::disk('avatars')->assertExists($old);
        $this->assertCount(1, Storage::disk('avatars')->allFiles());
    }
}
