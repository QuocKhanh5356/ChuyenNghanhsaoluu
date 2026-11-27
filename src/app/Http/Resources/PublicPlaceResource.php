<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicPlaceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Allowlist công khai: không trả người gửi, người duyệt hoặc ghi chú nội bộ.
        return [
            'id' => (int) $this->id,
            'name' => $this->name,
            'review_summary' => ['count' => (int) $this->reviews_count, 'average' => $this->reviews_avg_rating === null ? null : round((float) $this->reviews_avg_rating, 1)],
            'address' => $this->address,
            'latitude' => (float) $this->latitude,
            'longitude' => (float) $this->longitude,
            'verified_details' => $this->when(! empty($this->thong_tin_bo_sung), fn () => array_intersect_key($this->thong_tin_bo_sung, array_flip(['phone', 'phone_source', 'price', 'external_rating', 'checked_on', 'photos_source']))),
            'thumbnail' => $this->when($request->routeIs('public.places.index'), function () {
                $image = $this->images->first();

                return $image ? route('place-images.show', $image, false) : null;
            }),
            'category' => [
                'id' => (int) $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
                'icon_url' => $this->category->imageUrl(),
            ],
            'images' => $this->when($request->routeIs('public.places.show'), fn () => $this->images->map(fn ($image) => [
                'id' => (int) $image->id, 'url' => route('place-images.show', $image, false),
            ])->values()),
            'description' => $this->when($request->routeIs('public.places.show'), fn () => $this->description),
            'source_url' => $this->when($request->routeIs('public.places.show'), fn () => $this->source_url),
        ];
    }
}
