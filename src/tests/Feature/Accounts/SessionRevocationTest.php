<?php

namespace Tests\Feature\Accounts;

use App\Services\AdminAccountService;

class SessionRevocationTest extends AccountTestCase
{
    private function cycleStatus(): void
    {
        $service = app(AdminAccountService::class);
        $service->setActive($this->target, false, $this->payload()['revision'], $this->admin);
        $service->setActive($this->target, true, $this->payload(true)['revision'], $this->admin);
    }

    public function test_existing_legacy_session_version_zero_continues_after_migration(): void
    {
        $this->actingAs($this->target)->get('/account')->assertOk();
        $this->assertAuthenticatedAs($this->target);
    }

    public function test_session_is_revoked_even_if_unlocked_before_next_request(): void
    {
        $this->cycleStatus();
        $this->actingAs($this->target->fresh())->withSession(['auth_version' => 0, 'private_note' => 'remove'])->get('/account')
            ->assertRedirect('/login')->assertSessionHasErrors('email')->assertSessionMissing('private_note');
        $this->assertGuest('web');
    }

    public function test_missing_legacy_stamp_is_also_rejected_after_lock_unlock(): void
    {
        $this->cycleStatus();
        $this->actingAs($this->target->fresh())->getJson('/account')->assertForbidden();
        $this->assertGuest('web');
    }

    public function test_revoked_session_cannot_submit_proposal_or_access_private_pages(): void
    {
        $this->cycleStatus();
        $this->actingAs($this->target->fresh())->withSession(['auth_version' => 0])->postJson('/proposals', [])->assertForbidden();
        $this->assertGuest('web');
        $this->assertDatabaseCount('dia_diem', 0);
    }

    public function test_login_after_unlock_stamps_new_version_and_allows_account(): void
    {
        $this->cycleStatus();
        $this->post('/login', ['email' => $this->target->email, 'password' => 'password'])->assertSessionHasNoErrors()->assertSessionHas('auth_version', 2)->assertRedirect('/account');
        $this->get('/account')->assertOk();
        $this->assertAuthenticatedAs($this->target);
    }

    public function test_locked_user_cannot_login_with_correct_password(): void
    {
        app(AdminAccountService::class)->setActive($this->target, false, $this->payload()['revision'], $this->admin);
        $this->postJson('/login', ['email' => $this->target->email, 'password' => 'password'])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertGuest('web');
    }

    public function test_invalid_session_stamp_cannot_bypass_revocation(): void
    {
        $this->actingAs($this->target)->withSession(['auth_version' => '0'])->getJson('/account')->assertForbidden();
        $this->assertGuest('web');
    }

    public function test_registration_cannot_set_auth_version_and_valid_registration_stamps_zero(): void
    {
        $data = ['name' => 'Người mới', 'email' => 'new@example.test', 'password' => 'Password123', 'password_confirmation' => 'Password123'];
        $this->postJson('/register', array_merge($data, ['auth_version' => 5]))->assertUnprocessable()->assertJsonValidationErrors('auth_version');
        $this->post('/register', $data)->assertSessionHasNoErrors()->assertSessionHas('auth_version', 0)->assertRedirect('/account');
        $this->get('/account')->assertOk();
    }

    public function test_auth_version_is_not_mass_assignable_or_serialized(): void
    {
        $this->target->fill(['auth_version' => 999, 'role' => 'admin', 'is_active' => false]);
        $this->target->save();
        $this->assertSame(0, $this->target->fresh()->auth_version);
        $this->assertSame('user', $this->target->fresh()->role);
        $this->assertTrue($this->target->fresh()->is_active);
        $this->assertArrayNotHasKey('auth_version', $this->target->fresh()->toArray());
    }
}
