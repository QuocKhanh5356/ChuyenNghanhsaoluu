<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CategoryImageController extends Controller
{
    public function show(Request $request, Category $category): StreamedResponse
    {
        abort_unless($category->is_active || $request->user('web')?->isAdmin(), 404);
        $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$category->avatar_mime_type] ?? null;
        abort_unless($extension && preg_match('#^'.preg_quote((string) $category->id, '#').'/[a-f0-9-]{36}\\.(jpg|png|webp)$#D', $category->avatar_path ?? ''), 404);
        $disk = Storage::disk('category_images');
        abort_unless($disk->exists($category->avatar_path), 404);

        return $disk->response($category->avatar_path, 'service-'.$category->id.'.'.$extension, [
            'Content-Type' => $category->avatar_mime_type,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ], 'inline');
    }
}
