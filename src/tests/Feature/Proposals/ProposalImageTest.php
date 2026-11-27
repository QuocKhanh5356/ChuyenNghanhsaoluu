<?php

namespace Tests\Feature\Proposals;

use Illuminate\Support\Facades\Storage;

class ProposalImageTest extends ProposalTestCase
{
    public function test_outside_city_image_is_not_public_but_owner_and_admin_keep_access(): void
    {
        $place = $this->proposal(true);
        $url = '/place-images/'.$place->images->first()->id;
        $place->forceFill(['status' => 'approved', 'is_public' => true, 'latitude' => 10.77, 'longitude' => 106.7])->save();

        auth()->logout();
        $this->get($url)->assertNotFound();
        $this->actingAs($this->user)->get($url)->assertOk();
        $this->actingAs($this->admin)->get($url)->assertOk();
    }

    public function test_pending_image_is_owner_and_admin_only_with_404_for_everyone_else(): void
    {
        $place = $this->proposal(true);
        $image = $place->images->first();
        $url = '/place-images/'.$image->id;
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $this->get($url)->headers->get('Cache-Control'));
        $this->actingAs($this->other)->get($url)->assertNotFound();
        auth()->logout();
        $this->get($url)->assertNotFound();
        $this->actingAs($this->admin)->get($url)->assertOk();
        $this->get('/storage/'.$image->path)->assertForbidden();
        $this->get('/place-images/999999')->assertNotFound();
    }

    public function test_public_image_is_revoked_when_place_or_category_hidden_or_trashed(): void
    {
        $place = $this->proposal(true);
        $url = '/place-images/'.$place->images->first()->id;
        $this->actingAs($this->admin)->post('/admin/reviews/'.$place->id, $this->decision($place))->assertSessionHasNoErrors();
        auth()->logout();
        $this->get($url)->assertOk();
        $place->refresh();
        $place->is_public = false;
        $place->save();
        $this->get($url)->assertNotFound();
        $place->is_public = true;
        $place->save();
        $this->category->update(['is_active' => false]);
        $this->get($url)->assertNotFound();
        $this->category->update(['is_active' => true]);
        $this->get($url)->assertOk();
        $place->delete();
        $this->get($url)->assertNotFound();
        $this->actingAs($this->user)->get($url)->assertNotFound();
        $this->actingAs($this->admin)->get($url)->assertOk();
    }

    public function test_rejected_images_remain_private_and_owner_can_read_them(): void
    {
        $place = $this->proposal(true);
        $url = '/place-images/'.$place->images->first()->id;
        $this->actingAs($this->admin)->post('/admin/reviews/'.$place->id, $this->decision($place, ['decision' => 'reject', 'reason' => 'Chưa rõ địa chỉ']))->assertSessionHasNoErrors();
        auth()->logout();
        $this->get($url)->assertNotFound();
        $this->actingAs($this->user)->get($url)->assertOk();
        $this->actingAs($this->other)->get($url)->assertNotFound();
    }

    public function test_missing_file_or_invalid_disk_path_cannot_be_served(): void
    {
        $place = $this->proposal(true);
        $image = $place->images->first();
        Storage::disk('place_images')->delete($image->path);
        $this->get('/place-images/'.$image->id)->assertNotFound();
        $image->update(['path' => '../private/secret.txt']);
        $this->get('/place-images/'.$image->id)->assertNotFound();
    }

    public function test_locked_account_cannot_read_private_image(): void
    {
        $place = $this->proposal(true);
        $this->user->forceFill(['is_active' => false])->save();
        $this->get('/place-images/'.$place->images->first()->id)->assertRedirect('/login');
    }
}
