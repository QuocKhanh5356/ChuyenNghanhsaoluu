<?php

namespace Tests\Feature\PublicPlaces;

use App\Models\Category;
use App\Models\Place;
use App\Models\PlaceReview;
use App\Models\User;
use App\Services\AdminAccountService;
use App\Services\AdminPlaceService;
use App\Support\AccountRecordVersion;
use App\Support\AdminRecordVersion;

class PlaceReviewTest extends PublicPlacesTestCase
{
    private User $user;

    private Place $place;

    private string $endpoint;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $category = Category::create(['name' => 'Khách sạn', 'slug' => 'khach-san', 'is_active' => true]);
        $this->place = Place::forceCreate(['name' => 'Địa điểm kiểm thử', 'address' => 'Địa chỉ thử nghiệm', 'submitted_by' => $this->user->id, 'category_id' => $category->id, 'latitude' => 9.934, 'longitude' => 106.345, 'status' => 'approved', 'is_public' => true]);
        $this->endpoint = route('place-reviews.index', $this->place);
    }

    public function test_guests_can_read_but_only_active_accounts_can_submit_valid_scores(): void
    {
        $this->getJson($this->endpoint)->assertOk()->assertJsonPath('summary.count', 0)->assertJsonPath('summary.average', null)->assertJsonPath('mine', null);
        $this->postJson($this->endpoint, ['rating' => 5])->assertUnauthorized();
        $this->actingAs($this->user);
        foreach ([0, 6, 2.5, 'invalid', null] as $rating) {
            $this->postJson($this->endpoint, ['rating' => $rating])->assertUnprocessable()->assertJsonValidationErrors('rating');
        }
        $this->postJson($this->endpoint, ['rating' => 4, 'comment' => str_repeat('a', 2001)])->assertUnprocessable()->assertJsonValidationErrors('comment');
        $this->postJson($this->endpoint, ['rating' => 4, 'user_id' => 999])->assertUnprocessable()->assertJsonValidationErrors('user_id');
        $this->user->forceFill(['is_active' => false])->save();
        $this->postJson($this->endpoint, ['rating' => 4])->assertForbidden();
        $this->assertDatabaseCount('danh_gia_dia_diem', 0);
    }

    public function test_each_account_has_one_editable_review_and_summary_counts_people_once(): void
    {
        $this->actingAs($this->user)->postJson($this->endpoint, ['rating' => 3, 'comment' => ' Nhận xét ban đầu '])->assertOk();
        $id = PlaceReview::sole()->id;
        $this->postJson($this->endpoint, ['rating' => 5, 'comment' => '<script>test</script>'])->assertOk();
        $this->assertDatabaseCount('danh_gia_dia_diem', 1);
        $this->assertDatabaseHas('danh_gia_dia_diem', ['id' => $id, 'rating' => 5, 'comment' => '<script>test</script>']);
        $this->getJson($this->endpoint)->assertOk()->assertJsonPath('mine.rating', 5)->assertJsonPath('summary.average', 5)->assertJsonPath('summary.count', 1);
        $second = User::factory()->create();
        $this->actingAs($second)->postJson($this->endpoint, ['rating' => 2, 'comment' => '0'])->assertOk();
        $this->getJson($this->endpoint)->assertJsonPath('summary.average', 3.5)->assertJsonPath('summary.count', 2)->assertJsonPath('mine.rating', 2)->assertJsonPath('mine.comment', '0');
        $this->getJson('/api/places')->assertOk()->assertJsonPath('data.0.review_summary.count', 2)->assertJsonPath('data.0.review_summary.average', 3.5);
        auth('web')->logout();
        $response = $this->getJson($this->endpoint)->assertJsonPath('mine', null);
        $this->assertEqualsCanonicalizing(['id', 'name', 'rating', 'comment', 'updated_at'], array_keys($response->json('data.0')));
        $response->assertDontSee($this->user->email)->assertDontSee($second->email)->assertDontSee('user_id');
    }

    public function test_hidden_rejected_deleted_or_paused_places_cannot_be_read_or_reviewed(): void
    {
        $this->actingAs($this->user);
        $this->place->is_public = false;
        $this->place->save();
        $this->getJson($this->endpoint)->assertNotFound();
        $this->postJson($this->endpoint, ['rating' => 5])->assertNotFound();
        $this->place->is_public = true;
        $this->place->save();
        $this->place->category->update(['is_active' => false]);
        $this->getJson($this->endpoint)->assertNotFound();
        $this->postJson($this->endpoint, ['rating' => 5])->assertNotFound();
        $this->place->category->update(['is_active' => true]);
        $this->place->delete();
        $this->postJson($this->endpoint, ['rating' => 5])->assertNotFound();
        $this->assertDatabaseCount('danh_gia_dia_diem', 0);
    }

    public function test_reviews_paginate_and_keep_the_current_users_review_even_on_another_page(): void
    {
        $this->actingAs($this->user)->postJson($this->endpoint, ['rating' => 4])->assertOk();
        $this->travel(1)->minutes();
        foreach (User::factory()->count(11)->create() as $user) {
            PlaceReview::create(['place_id' => $this->place->id, 'user_id' => $user->id, 'rating' => 5]);
        }
        $this->getJson($this->endpoint)->assertJsonCount(10, 'data')->assertJsonPath('mine.rating', 4)->assertJsonPath('meta.last_page', 2);
        $this->getJson($this->endpoint.'?page=2')->assertJsonCount(2, 'data');
        $this->getJson($this->endpoint.'?page=0')->assertUnprocessable();
    }

    public function test_account_delete_anonymizes_reviews_and_permanent_place_delete_removes_them(): void
    {
        $this->actingAs($this->user)->postJson($this->endpoint, ['rating' => 4])->assertOk();
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        app(AdminAccountService::class)->delete($this->user, AccountRecordVersion::token($this->user->fresh()), $admin);
        $this->assertDatabaseHas('danh_gia_dia_diem', ['place_id' => $this->place->id, 'user_id' => null, 'rating' => 4]);
        $this->actingAs($admin)->getJson($this->endpoint)->assertOk()->assertJsonPath('data.0.name', 'Tài khoản đã xóa');
        $this->place->refresh();
        $this->place->delete();
        app(AdminPlaceService::class)->forceDelete($this->place, AdminRecordVersion::token($this->place->fresh()));
        $this->assertDatabaseCount('danh_gia_dia_diem', 0);
    }
}
