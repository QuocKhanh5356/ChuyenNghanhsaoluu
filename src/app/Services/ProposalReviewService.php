<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Place;
use App\Models\User;
use App\Support\AdminRecordVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProposalReviewService
{
    public function decide(Place $place, array $data, User $admin): void
    {
        abort_unless($admin->isAdmin(), 403);
        DB::transaction(function () use ($place, $data, $admin): void {
            $locked = Place::whereKey($place->id)->lockForUpdate()->firstOrFail();
            AdminRecordVersion::check($locked, $data['revision']);
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['decision' => 'Đề xuất này đã được xử lý. Hãy tải lại trang để xem kết quả.']);
            }
            $approve = $data['decision'] === 'approve';
            $public = $approve && (bool) ($data['is_public'] ?? false);
            $category = Category::whereKey($locked->category_id)->sharedLock()->firstOrFail();
            if ($public && ! $category->is_active) {
                throw ValidationException::withMessages(['is_public' => 'Danh mục đang tắt. Bỏ chọn công khai hoặc sửa danh mục trước khi duyệt.']);
            }
            $reason = $approve ? null : trim((string) ($data['reason'] ?? ''));
            if (! $approve && $reason === '') {
                throw ValidationException::withMessages(['reason' => 'Hãy nhập lý do từ chối.']);
            }
            $locked->status = $approve ? 'approved' : 'rejected';
            $locked->is_public = $public;
            $locked->reviewed_by = $admin->id;
            $locked->reviewed_at = now();
            $locked->rejection_reason = $reason;
            $locked->save();
            $locked->moderationLogs()->create(['reviewed_by' => $admin->id, 'decision' => $locked->status,
                'reason' => $reason, 'created_at' => now()]);
        });
    }
}
