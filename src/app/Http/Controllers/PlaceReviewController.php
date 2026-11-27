<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePlaceReviewRequest;
use App\Models\Category;
use App\Models\Place;
use App\Models\PlaceReview;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlaceReviewController extends Controller
{
    public function index(Request $request, string $place): JsonResponse
    {
        Place::publiclyVisible()->whereHas('category', fn ($query) => $query->where('is_active', true))->findOrFail($place);
        $request->validate(['page' => ['nullable', 'integer', 'min:1', 'max:100000']]);
        $query = PlaceReview::where('place_id', $place);
        $histogram = (clone $query)->selectRaw('rating, COUNT(*) as total')->groupBy('rating')->pluck('total', 'rating');
        $count = (int) $histogram->sum();
        $average = $count ? round($histogram->map(fn ($total, $rating) => $rating * $total)->sum() / $count, 1) : null;
        $reviews = (clone $query)->with('user:id,name')->latest('updated_at')->latest('id')->paginate(10);
        $mine = $request->user('web') ? (clone $query)->where('user_id', $request->user('web')->id)->first() : null;

        return response()->json([
            'summary' => ['count' => $count, 'average' => $average, 'stars' => collect(range(5, 1))->map(fn ($rating) => ['rating' => $rating, 'count' => (int) ($histogram[$rating] ?? 0)])->all()],
            'data' => $reviews->map(fn (PlaceReview $review) => ['id' => $review->id, 'name' => $review->user?->name ?? 'Tài khoản đã xóa', 'rating' => $review->rating, 'comment' => $review->comment, 'updated_at' => $review->updated_at->toIso8601String()])->all(),
            'mine' => $mine ? ['rating' => $mine->rating, 'comment' => $mine->comment] : null,
            'meta' => ['current_page' => $reviews->currentPage(), 'last_page' => $reviews->lastPage()],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(StorePlaceReviewRequest $request, string $place): JsonResponse
    {
        DB::transaction(function () use ($request, $place): void {
            $user = User::whereKey($request->user('web')->id)->sharedLock()->firstOrFail();
            abort_unless($user->is_active, 403);
            $point = Place::publiclyVisible()->whereKey($place)->lockForUpdate()->firstOrFail();
            $category = Category::whereKey($point->category_id)->sharedLock()->firstOrFail();
            abort_unless($category->is_active, 404);
            $comment = trim((string) $request->validated('comment'));
            PlaceReview::updateOrCreate(['place_id' => $point->id, 'user_id' => $user->id], [
                'rating' => $request->integer('rating'), 'comment' => $comment === '' ? null : $comment,
            ]);
        }, 3);

        return response()->json(['message' => 'Đã lưu đánh giá của bạn.']);
    }
}
