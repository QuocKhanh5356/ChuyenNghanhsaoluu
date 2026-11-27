<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Place;
use App\Models\User;
use App\Support\AdminRecordVersion;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AdminPlaceService
{
    private function checkPublication(Place $place, bool $public, Category $category): void
    {
        if ($public && $place->status !== 'approved') {
            throw ValidationException::withMessages(['is_public' => 'Chỉ địa điểm đã duyệt mới được công khai. Chỉnh sửa thông tin không thay thế bước duyệt đề xuất.']);
        }
        if ($public && ! $category->is_active) {
            throw ValidationException::withMessages(['is_public' => 'Danh mục đang tắt. Chọn danh mục đang hoạt động hoặc tắt công khai địa điểm.']);
        }
    }

    private function category(int $id): Category
    {
        $category = Category::whereKey($id)->sharedLock()->first();
        if (! $category) {
            throw ValidationException::withMessages(['category_id' => 'Danh mục không còn tồn tại. Vui lòng chọn lại.']);
        }

        return $category;
    }

    public function save(array $data, User $admin, ?Place $place = null): Place
    {
        return DB::transaction(function () use ($data, $admin, $place): Place {
            $new = $place === null;
            if (! $new) {
                $place = Place::whereKey($place->id)->lockForUpdate()->firstOrFail();
                AdminRecordVersion::check($place, $data['revision']);
                if ((int) $data['category_id'] !== (int) $place->category_id) {
                    throw ValidationException::withMessages(['category_id' => 'Dịch vụ được khóa khi chỉnh sửa địa điểm.']);
                }
            } else {
                $place = new Place;
                // Điểm do admin trực tiếp nhập được xác nhận tại bước lưu; đề xuất của user sẽ có luồng riêng.
                $place->submitted_by = $admin->id;
                $place->status = 'approved';
            }
            $category = $this->category((int) $data['category_id']);
            $public = (bool) $data['is_public'];
            $this->checkPublication($place, $public, $category);
            $place->fill(Arr::only($data, ['name', 'category_id', 'address', 'description', 'latitude', 'longitude']));
            $place->is_public = $public;
            if (array_key_exists('phone', $data)) {
                $details = $place->thong_tin_bo_sung ?? [];
                $phone = $data['phone'] ?? '';
                if (($details['phone'] ?? '') !== $phone) {
                    unset($details['phone_source']);
                }
                $details['phone'] = $phone;
                $place->thong_tin_bo_sung = $details;
            }
            if ($new && $place->status === 'approved') {
                $place->reviewed_by = $admin->id;
                $place->reviewed_at = now();
            }
            $place->save();

            return $place;
        });
    }

    public function visibility(Place $place, bool $public, string $revision): void
    {
        DB::transaction(function () use ($place, $public, $revision): void {
            $locked = Place::whereKey($place->id)->lockForUpdate()->firstOrFail();
            AdminRecordVersion::check($locked, $revision);
            $this->checkPublication($locked, $public, $this->category($locked->category_id));
            $locked->is_public = $public;
            $locked->save();
        });
    }

    public function delete(Place $place, string $revision): void
    {
        DB::transaction(function () use ($place, $revision): void {
            $locked = Place::whereKey($place->id)->lockForUpdate()->firstOrFail();
            AdminRecordVersion::check($locked, $revision);
            $locked->is_public = false;
            $locked->save();
            $locked->delete();
        });
    }

    public function restore(Place $place, string $revision): void
    {
        DB::transaction(function () use ($place, $revision): void {
            $locked = Place::withTrashed()->whereKey($place->id)->lockForUpdate()->firstOrFail();
            AdminRecordVersion::check($locked, $revision);
            if (! $locked->trashed()) {
                throw ValidationException::withMessages(['place' => 'Địa điểm này không nằm trong thùng rác.']);
            }
            // Khôi phục dữ liệu trước; admin quyết định công khai bằng thao tác riêng.
            $locked->is_public = false;
            $locked->restore();
        });
    }

    public function forceDelete(Place $place, string $revision): void
    {
        DB::transaction(function () use ($place, $revision): void {
            $locked = Place::withTrashed()->whereKey($place->id)->lockForUpdate()->firstOrFail();
            AdminRecordVersion::check($locked, $revision);
            if (! $locked->trashed()) {
                throw ValidationException::withMessages(['place' => 'Chỉ có thể xóa vĩnh viễn địa điểm đang trong thùng rác.']);
            }
            $paths = $locked->images()->pluck('path')->all();
            $locked->images()->delete();
            $locked->moderationLogs()->delete();
            $locked->forceDelete();
            DB::afterCommit(function () use ($paths): void {
                foreach ($paths as $path) {
                    try {
                        Storage::disk('place_images')->delete($path);
                    } catch (\Throwable $error) {
                        report($error);
                    }
                }
            });
        });
    }
}
