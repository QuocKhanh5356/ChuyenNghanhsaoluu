<?php

namespace App\Services;

use App\Models\Place;
use App\Support\AdminRecordVersion;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class AdminPlaceImagesService
{
    public static function version(Place $place): string
    {
        return hash('sha256', $place->images()->get(['id', 'path', 'sort_order'])->toJson());
    }

    public function update(Place $place, array $data, ?Closure $saveInformation = null): void
    {
        $disk = Storage::disk('place_images');
        $written = [];
        $removed = [];
        try {
            DB::transaction(function () use ($place, $data, $disk, $saveInformation, &$written, &$removed): void {
                $locked = Place::whereKey($place->id)->lockForUpdate()->firstOrFail();
                AdminRecordVersion::check($locked, $data['revision']);
                if (! hash_equals(self::version($locked), $data['image_revision'])) {
                    throw ValidationException::withMessages(['images' => 'Ảnh đã thay đổi. Vui lòng tải lại trang.']);
                }
                $images = $locked->images()->get();
                $editor = ! empty($data['photo_editor']);
                $removeIds = $data['remove_images'] ?? [];
                if ($editor && ! empty($data['avatar'])) {
                    $removeIds = array_merge($removeIds, $images->where('sort_order', 0)->pluck('id')->all());
                }
                $deleting = $images->whereIn('id', $removeIds);
                $remaining = $images->whereNotIn('id', $removeIds)->values();
                $newFiles = $data['images'] ?? [];
                if ($editor && $remaining->where('sort_order', '>', 0)->count() + count($newFiles) > 3) {
                    throw ValidationException::withMessages(['images' => 'Tối đa 3 ảnh bổ sung. Hãy bỏ bớt ảnh cũ trước khi thêm.']);
                }
                if (! $editor && $remaining->count() + count($newFiles) > 3) {
                    throw ValidationException::withMessages(['images' => 'Mỗi địa điểm tối đa 3 ảnh. Hãy bỏ bớt ảnh cũ trước khi thêm.']);
                }
                foreach ($deleting as $image) {
                    $removed[] = $image->path;
                    $image->delete();
                }
                $galleryOrder = 1;
                foreach ($remaining as $index => $image) {
                    $image->update(['sort_order' => $editor ? ((int) $image->sort_order === 0 ? 0 : $galleryOrder++) : $index]);
                }
                $orders = [];
                $nextOrder = $editor ? max(1, (int) $remaining->max('sort_order') + 1) : $remaining->count();
                foreach ($newFiles as $index => $file) {
                    $orders[] = $nextOrder + $index;
                }
                if ($editor && ! empty($data['avatar'])) {
                    $newFiles[] = $data['avatar'];
                    $orders[] = 0;
                }
                foreach ($newFiles as $index => $file) {
                    $mime = $file->getMimeType();
                    $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
                    if (! $extension) {
                        throw ValidationException::withMessages(['images' => 'Chỉ nhận ảnh JPG, PNG hoặc WebP.']);
                    }
                    $path = $locked->id.'/'.Str::uuid().'.'.$extension;
                    $written[] = $path;
                    if (! $disk->put($path, file_get_contents($file->getRealPath()))) {
                        throw new \RuntimeException('Cannot store place image.');
                    }
                    $locked->images()->create(['path' => $path, 'mime_type' => $mime, 'size' => $file->getSize(), 'sort_order' => $orders[$index]]);
                }
                if ($saveInformation) {
                    $saveInformation($locked);
                }
                $locked->touch();
            });
        } catch (Throwable $error) {
            foreach ($written as $path) {
                try {
                    $disk->delete($path);
                } catch (Throwable $cleanupError) {
                    report($cleanupError);
                }
            }
            throw $error;
        }
        foreach ($removed as $path) {
            try {
                $disk->delete($path);
            } catch (Throwable $cleanupError) {
                report($cleanupError);
            }
        }
    }
}
