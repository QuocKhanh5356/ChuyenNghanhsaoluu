<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Place;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SeedDemoPlaces extends Command
{
    protected $signature = 'app:seed-demo-places {--admin-email= : Email admin đang hoạt động, dùng để gắn dữ liệu thử}';

    protected $description = 'Thêm 6 địa điểm [MINH HỌA] vào database để kiểm tra API; không phải dữ liệu thực tế';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->option('admin-email')));
        $admin = $email !== '' ? User::where('email', $email)->where('role', 'admin')->where('is_active', true)->first() : null;
        if (! $admin) {
            $this->error('Cần truyền --admin-email của một admin đang hoạt động. Chưa thêm dữ liệu.');

            return self::FAILURE;
        }

        $samples = [
            ['tram-xang', 'Trạm xăng', 9.933, 106.345],
            ['atm', 'ATM', 9.9345, 106.346],
            ['benh-vien', 'Bệnh viện', 9.935, 106.347],
            ['nha-thuoc', 'Nhà thuốc', 9.936, 106.348],
            ['tram-sac', 'Trạm sạc', 9.934, 106.349],
            ['diem-uong-nuoc', 'Điểm uống nước', 9.935, 106.35],
        ];
        $categories = Category::where('is_active', true)->whereIn('slug', array_column($samples, 0))->get()->keyBy('slug');
        if ($categories->count() !== count($samples)) {
            $this->error('Thiếu một số danh mục đang hoạt động. Kiểm tra CategorySeeder trước; chưa thêm dữ liệu.');

            return self::FAILURE;
        }

        $created = DB::transaction(function () use ($samples, $categories, $admin): int {
            $count = 0;
            foreach ($samples as [$slug, $label, $latitude, $longitude]) {
                $name = '[MINH HỌA] '.$label.' thử nghiệm 01';
                // Giữ nguyên nếu đã có: không bật công khai/duyệt lại bản ghi đã được sửa.
                if (Place::withTrashed()->where('name', $name)->where('category_id', $categories[$slug]->id)->exists()) {
                    continue;
                }
                $place = new Place([
                    'name' => $name, 'category_id' => $categories[$slug]->id,
                    'address' => 'Vị trí mô phỏng gần trung tâm Trà Vinh; không phải địa chỉ tra cứu thực tế.',
                    'description' => 'Đây là dữ liệu thử được lưu trong MySQL để kiểm tra API, danh sách và bản đồ. Tên và tọa độ chỉ để minh họa, chưa được khảo sát thực tế.',
                    'latitude' => $latitude, 'longitude' => $longitude,
                ]);
                $place->submitted_by = $admin->id;
                $place->status = 'approved';
                $place->is_public = true;
                $place->reviewed_by = $admin->id;
                $place->reviewed_at = now();
                $place->save();
                $count++;
            }

            return $count;
        });

        $this->info("Đã thêm {$created} địa điểm [MINH HỌA]. Đây là dữ liệu thử, không phải thông tin thực tế.");

        return self::SUCCESS;
    }
}
