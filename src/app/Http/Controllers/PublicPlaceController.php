<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicPlacesRequest;
use App\Http\Resources\PublicPlaceResource;
use App\Models\Place;
use App\Support\TraVinhArea;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class PublicPlaceController extends Controller
{
    private function publicQuery(): Builder
    {
        return Place::query()->publiclyVisible()
            ->whereHas('category', fn (Builder $query) => $query->where('is_active', true))
            ->with('category:id,name,slug,avatar_path')->withCount('reviews')->withAvg('reviews', 'rating');
    }

    public function index(PublicPlacesRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $query = $this->publicQuery()->with('images');
        if (($region = $filters['region'] ?? 'all') !== 'all') {
            TraVinhArea::constrain($query, $region);
        }

        if (($slug = $filters['category'] ?? '') !== '') {
            $query->whereHas('category', fn (Builder $category) => $category->where('slug', $slug));
        }
        if (($keyword = $filters['q'] ?? '') !== '') {
            // Escape ký tự LIKE để %, _ và ! được tìm như ký tự thông thường.
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword).'%';
            $query->where(function (Builder $search) use ($pattern): void {
                $search->whereRaw("dia_diem.name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("dia_diem.address LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        $places = $query->orderBy('dia_diem.id')->paginate(
            (int) ($filters['per_page'] ?? 12),
            ['dia_diem.id', 'dia_diem.category_id', 'dia_diem.name', 'dia_diem.address', 'dia_diem.latitude', 'dia_diem.longitude', 'dia_diem.thong_tin_bo_sung'],
            'page',
            (int) ($filters['page'] ?? 1),
        )->appends($request->safe()->only(['q', 'category', 'per_page', 'region']));

        return PublicPlaceResource::collection($places)->response()->header('Cache-Control', 'no-store');
    }

    public function show(string $place): JsonResponse
    {
        // Không dùng binding không giới hạn: cả admin cũng chỉ thấy bản ghi công khai tại API này.
        $record = $this->publicQuery()->with('images')->whereKey($place)->firstOrFail();

        return (new PublicPlaceResource($record))->response()->header('Cache-Control', 'no-store');
    }
}
