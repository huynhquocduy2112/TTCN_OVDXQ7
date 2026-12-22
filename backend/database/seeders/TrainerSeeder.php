<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Thêm huấn luyện viên mẫu và gán chuyên môn.
 * Chạy: php artisan db:seed --class=TrainerSeeder
 */
class TrainerSeeder extends Seeder
{
    public function run(): void
    {
        User::where('phone', '0900000003')->update(['name' => 'Minh Tuấn', 'specialty' => 'Tăng cơ · Giảm mỡ']);
        User::firstOrCreate(['phone' => '0900000005'], ['name' => 'Thu Hà', 'role' => 'trainer', 'specialty' => 'Yoga · Dẻo dai']);
        User::firstOrCreate(['phone' => '0900000006'], ['name' => 'Quang Huy', 'role' => 'trainer', 'specialty' => 'Cardio · Sức bền']);
    }
}
