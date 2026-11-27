<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

class StrictAdminRequestForgery extends PreventRequestForgery
{
    protected function runningUnitTests(): bool
    {
        return false;
    }
}

class AdminRequestForgeryTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->bind(PreventRequestForgery::class, StrictAdminRequestForgery::class);
        $this->actingAs($this->admin, 'web');
    }

    public function test_admin_write_without_csrf_is_rejected(): void
    {
        $place = $this->point();
        $this->post('/admin/categories', ['name' => 'Không lưu', 'slug' => 'khong-luu', 'is_active' => true])->assertStatus(419);
        $this->post('/admin/places', $this->pointData())->assertStatus(419);
        $this->patch('/admin/places/'.$place->id.'/visibility', ['revision' => $this->version($place), 'is_public' => false])->assertStatus(419);
        $this->delete('/admin/places/'.$place->id, ['revision' => $this->version($place)])->assertStatus(419);
        $this->assertDatabaseCount('dia_diem', 1);
        $this->assertTrue($place->fresh()->is_public);
    }

    public function test_valid_csrf_allows_admin_creation(): void
    {
        $this->withSession(['_token' => 'admin-valid-token'])->post('/admin/places', $this->pointData(['_token' => 'admin-valid-token']))
            ->assertRedirect();
        $this->assertDatabaseCount('dia_diem', 1);
    }
}
