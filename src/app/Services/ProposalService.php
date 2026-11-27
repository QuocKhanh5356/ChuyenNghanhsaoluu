<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Place;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProposalService
{
    public function submit(array $data, User $user): Place
    {
        $paths = [];
        $disk = Storage::disk('place_images');
        try {
            return DB::transaction(function () use ($data, $user, $disk, &$paths): Place {
                $category = Category::whereKey($data['category_id'])->sharedLock()->first();
                if (! $category?->is_active) {
                    throw ValidationException::withMessages(['category_id' => 'Loại tiện ích không còn hoạt động. Vui lòng chọn lại.']);
                }
                $place = new Place(Arr::only($data, ['category_id', 'name', 'address', 'description', 'latitude', 'longitude']));
                $place->submitted_by = $user->id;
                $place->status = 'pending';
                $place->is_public = false;
                if (array_key_exists('phone', $data)) {
                    $place->thong_tin_bo_sung = ['phone' => $data['phone'] ?? ''];
                }
                $place->save();
                foreach ($data['images'] ?? [] as $index => $file) {
                    // MIME lấy từ nội dung; không dùng tên hoặc đường dẫn do trình duyệt cung cấp.
                    $mime = $file->getMimeType();
                    $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
                    if (! $extension) {
                        throw ValidationException::withMessages(['images' => 'Ảnh tải lên không hợp lệ.']);
                    }
                    $path = $place->id.'/'.Str::uuid().'.'.$extension;
                    $paths[] = $path; // Ghi nhận trước khi lưu để dọn cả trường hợp ghi tệp dở dang.
                    $stream = fopen($file->getRealPath(), 'rb');
                    try {
                        if (! $disk->put($path, $stream)) {
                            throw new \RuntimeException('Cannot store proposal image.');
                        }
                    } finally {
                        if (is_resource($stream)) {
                            fclose($stream);
                        }
                    }
                    $place->images()->create(['path' => $path, 'mime_type' => $mime,
                        'size' => $file->getSize(), 'sort_order' => $index]);
                }

                return $place;
            });
        } catch (Throwable $error) {
            foreach ($paths as $path) {
                try {
                    $disk->delete($path);
                } catch (Throwable $cleanupError) {
                    report($cleanupError);
                }
            }
            throw $error;
        }
    }
}
