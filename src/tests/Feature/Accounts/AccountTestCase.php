<?php

namespace Tests\Feature\Accounts;

use App\Models\User;
use App\Support\AccountRecordVersion;
use Tests\Feature\PublicPlaces\PublicPlacesTestCase;

abstract class AccountTestCase extends PublicPlacesTestCase
{
    protected User $admin;

    protected User $target;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->target = User::factory()->create(['name' => 'Người dùng kiểm thử', 'email' => 'target@example.test']);
    }

    protected function payload(bool $active = false, ?User $user = null): array
    {
        return ['is_active' => $active, 'revision' => AccountRecordVersion::token(($user ?? $this->target)->fresh())];
    }

    protected function endpoint(?User $user = null): string
    {
        return '/admin/accounts/'.($user ?? $this->target)->id;
    }
}
