<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Trạm xăng', 'slug' => 'tram-xang'],
            ['name' => 'Khách sạn', 'slug' => 'khach-san'],
            ['name' => 'ATM', 'slug' => 'atm'],
            ['name' => 'Bệnh viện', 'slug' => 'benh-vien'],
            ['name' => 'Rửa xe ô tô', 'slug' => 'rua-xe-o-to'],
            ['name' => 'Cho thuê ô tô', 'slug' => 'dich-vu-cong-cong'],
            ['name' => 'Trạm sạc', 'slug' => 'tram-sac'],
            ['name' => 'Hiệu thuốc', 'slug' => 'nha-thuoc'],
            ['name' => 'Bãi đỗ xe', 'slug' => 'diem-uong-nuoc'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                ['slug' => $category['slug']],
                [
                    'name' => $category['name'],
                    'is_active' => true,
                ]
            );
        }
    }
}
