<?php

namespace Tests\Feature\Accounts;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

class StrictAccountForgery extends PreventRequestForgery
{
    protected function runningUnitTests(): bool
    {
        return false;
    }
}

class AccountForgeryTest extends AccountTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->bind(PreventRequestForgery::class, StrictAccountForgery::class);
        $this->actingAs($this->admin);
    }

    public function test_missing_and_wrong_csrf_cannot_change_account(): void
    {
        $this->patch($this->endpoint(), $this->payload())->assertStatus(419);
        $this->withSession(['_token' => 'valid-account-token'])->patch($this->endpoint(), array_merge($this->payload(), ['_token' => 'wrong']))->assertStatus(419);
        $this->assertTrue($this->target->fresh()->is_active);
        $this->assertSame(0, $this->target->fresh()->auth_version);
    }

    public function test_valid_csrf_can_lock_account(): void
    {
        $this->withSession(['_token' => 'valid-account-token'])->patch($this->endpoint(), array_merge($this->payload(), ['_token' => 'valid-account-token']))->assertSessionHasNoErrors()->assertRedirect('/admin/accounts');
        $this->assertFalse($this->target->fresh()->is_active);
    }
}
