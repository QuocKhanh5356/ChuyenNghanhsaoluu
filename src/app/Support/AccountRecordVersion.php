<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Validation\ValidationException;

class AccountRecordVersion
{
    public static function token(User $user): string
    {
        // Không đưa password hoặc remember_token vào HTML; version chỉ gồm dữ liệu quản trị.
        return hash_hmac('sha256', json_encode([
            'id' => (int) $user->id, 'name' => $user->name, 'email' => $user->email,
            'role' => $user->role, 'active' => (bool) $user->is_active,
            'auth_version' => (int) $user->auth_version,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), (string) config('app.key'));
    }

    public static function check(User $user, string $revision): void
    {
        if (! hash_equals(self::token($user), $revision)) {
            throw ValidationException::withMessages(['revision' => 'Tài khoản đã được thay đổi. Vui lòng tải lại danh sách trước khi thao tác.']);
        }
    }
}
