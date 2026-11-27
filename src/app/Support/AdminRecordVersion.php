<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class AdminRecordVersion
{
    public static function token(Model $model): string
    {
        // Exclude computed counts. The token represents the persisted record, not its relations.
        $attributes = array_filter($model->getRawOriginal(), fn ($key) => ! str_ends_with($key, '_count'), ARRAY_FILTER_USE_KEY);
        ksort($attributes);

        return hash('sha256', json_encode($attributes, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    public static function check(Model $record, string $expected): void
    {
        if (! hash_equals(self::token($record), $expected)) {
            throw ValidationException::withMessages([
                'revision' => 'Dữ liệu đã được thay đổi bởi thao tác khác. Vui lòng tải lại trang trước khi lưu.',
            ]);
        }
    }
}
