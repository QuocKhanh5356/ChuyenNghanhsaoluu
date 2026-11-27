<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Dữ liệu nền an toàn để chạy lại: chỉ khởi tạo các loại tiện ích.
        // Tài khoản admin được tạo chủ động bằng: php artisan app:create-admin
        $this->call(CategorySeeder::class);
    }
}
