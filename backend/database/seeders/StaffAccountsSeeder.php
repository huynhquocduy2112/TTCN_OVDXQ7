<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Đặt mật khẩu DEMO cho tài khoản nhân viên (chỉ dùng khi chạy thử, đổi khi triển khai thật).
 * Chạy: php artisan db:seed --class=StaffAccountsSeeder
 *   admin 0900000001 · lễ tân 0900000002 · PT 0900000003 / 0900000005 / 0900000006
 *   mật khẩu chung: 123456
 */
class StaffAccountsSeeder extends Seeder
{
    public function run(): void
    {
        User::where('phone', '0900000001')->update(['name' => 'Quản trị viên']);
        User::where('phone', '0900000002')->update(['name' => 'Lễ tân Ngọc Anh']);

        foreach (User::whereIn('role', ['admin', 'receptionist', 'trainer'])->get() as $u) {
            $u->update(['password' => '123456', 'status' => 'active']);
        }
    }
}
