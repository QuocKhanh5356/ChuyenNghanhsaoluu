<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Place;
use Illuminate\Console\Command;

class CheckPublicPlaces extends Command
{
    protected $signature = 'app:check-public-places {--json : Trả các số đếm dạng JSON}';

    protected $description = 'Đọc số liệu địa điểm để đối chiếu database với API; không thay đổi dữ liệu';

    public function handle(): int
    {
        $counts = [
            'places_not_deleted' => Place::count(),
            'publicly_visible' => Place::publiclyVisible()->whereHas('category', fn ($query) => $query->where('is_active', true))->count(),
            'pending' => Place::where('status', 'pending')->count(),
            'approved_hidden' => Place::where('status', 'approved')->where('is_public', false)->count(),
            'trashed' => Place::onlyTrashed()->count(),
            'active_categories' => Category::where('is_active', true)->count(),
        ];
        if ($this->option('json')) {
            $this->line(json_encode($counts, JSON_THROW_ON_ERROR));
        } else {
            $this->table(['Nội dung', 'Số lượng'], [
                ['Địa điểm chưa xóa', $counts['places_not_deleted']],
                ['Địa điểm được API công khai trả về', $counts['publicly_visible']],
                ['Chờ duyệt', $counts['pending']], ['Đã duyệt nhưng đang ẩn', $counts['approved_hidden']],
                ['Trong thùng rác', $counts['trashed']], ['Danh mục hoạt động', $counts['active_categories']],
            ]);
            if ($counts['publicly_visible'] === 0) {
                $this->comment('Chưa có địa điểm thỏa điều kiện công khai. Vào /admin/places để kiểm tra hoặc thêm địa điểm.');
            }
        }

        return self::SUCCESS;
    }
}
