<?php

namespace App\Services;

use App\Models\User;
use App\Support\AccountRecordVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminAccountService
{
    public function delete(User $target, string $revision, User $actor): void
    {
        DB::transaction(function () use ($target, $revision, $actor): void {
            $admins = User::where('role', 'admin')->where('is_active', true)->orderBy('id')->lockForUpdate()->get(['id']);
            $currentActor = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            abort_unless($currentActor->isAdmin(), 403);
            $user = User::whereKey($target->id)->lockForUpdate()->firstOrFail();
            AccountRecordVersion::check($user, $revision);
            if ($user->id === $currentActor->id) {
                throw ValidationException::withMessages(['account' => 'Không thể xóa tài khoản đang sử dụng.']);
            }
            if ($user->role === 'admin' && $user->is_active && $admins->count() <= 1) {
                throw ValidationException::withMessages(['account' => 'Phải giữ ít nhất một tài khoản quản lý hoạt động.']);
            }
            $avatar = $user->avatar_path;
            DB::table('dia_diem')->where('submitted_by', $user->id)->update(['submitted_by' => null]);
            DB::table('dia_diem')->where('reviewed_by', $user->id)->update(['reviewed_by' => null]);
            DB::table('nhat_ky_duyet')->where('reviewed_by', $user->id)->update(['reviewed_by' => null]);
            DB::table('phien_dang_nhap')->where('user_id', $user->id)->delete();
            DB::table('ma_dat_lai_mat_khau')->where('email', $user->email)->delete();
            $user->delete();
            if ($avatar) {
                DB::afterCommit(function () use ($avatar): void {
                    try {
                        Storage::disk('avatars')->delete($avatar);
                    } catch (\Throwable $error) {
                        report($error);
                    }
                });
            }
        }, 3);
    }

    public function setActive(User $target, bool $active, string $revision, User $actor): bool
    {
        return DB::transaction(function () use ($target, $active, $revision, $actor): bool {
            // Mọi thao tác trạng thái cùng khóa tập admin theo cùng thứ tự trước khi khóa đích.
            // MySQL dùng locking read mới nhất; hai admin không cùng vượt qua kiểm tra số lượng.
            $admins = User::where('role', 'admin')->where('is_active', true)
                ->orderBy('id')->lockForUpdate()->get(['id']);
            $currentActor = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            abort_unless($currentActor->isAdmin(), 403);
            $user = User::whereKey($target->id)->lockForUpdate()->firstOrFail();
            AccountRecordVersion::check($user, $revision);
            if (! $active && $user->role === 'admin' && $user->is_active && $admins->count() <= 1) {
                throw ValidationException::withMessages(['is_active' => 'Phải giữ ít nhất một admin đang hoạt động.']);
            }
            if (! $active && $user->id === $currentActor->id) {
                throw ValidationException::withMessages(['is_active' => 'Bạn không được tự khóa tài khoản đang sử dụng.']);
            }
            if ((bool) $user->is_active === $active) {
                return false;
            }
            $user->is_active = $active;
            $user->auth_version = (int) $user->auth_version + 1;
            $user->remember_token = Str::random(60);
            $user->save();

            return true;
        }, 3);
    }
}
