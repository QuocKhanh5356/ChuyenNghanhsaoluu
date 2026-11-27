<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\JsonResponse;

class PublicCategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'avatar_path'])
            ->map(fn (Category $category) => ['id' => $category->id, 'name' => $category->name, 'slug' => $category->slug, 'icon_url' => $category->imageUrl()]);

        return response()->json([
            'data' => $categories,
        ])->header('Cache-Control', 'no-store');
    }
}
