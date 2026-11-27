<?php

namespace Tests\Feature\Proposals;

use App\Models\Place;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

class StrictProposalForgery extends PreventRequestForgery
{
    protected function runningUnitTests(): bool
    {
        return false;
    }
}

class ProposalForgeryTest extends ProposalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->bind(PreventRequestForgery::class, StrictProposalForgery::class);
    }

    public function test_submission_and_review_require_csrf(): void
    {
        $this->actingAs($this->user)->post('/proposals', $this->data())->assertStatus(419);
        $this->assertDatabaseCount('dia_diem', 0);
        $this->withSession(['_token' => 'valid-proposal-token'])->post('/proposals', $this->data(['_token' => 'valid-proposal-token']))->assertSessionHasNoErrors()->assertRedirect();
        $place = Place::firstOrFail();
        $this->actingAs($this->admin)->post('/admin/reviews/'.$place->id, $this->decision($place))->assertStatus(419);
        $this->assertSame('pending', $place->fresh()->status);
        $this->post('/admin/reviews/'.$place->id, $this->decision($place, ['_token' => 'valid-proposal-token']))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('approved', $place->fresh()->status);
    }
}
