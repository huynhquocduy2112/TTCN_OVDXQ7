<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Tài khoản nhân viên (đăng nhập bằng số điện thoại)
        User::create(['name' => 'Quản trị viên', 'phone' => '0900000001', 'role' => 'admin']);
        $reception = User::create(['name' => 'Lễ tân', 'phone' => '0900000002', 'role' => 'receptionist']);
        User::create(['name' => 'Huấn luyện viên 1', 'phone' => '0900000003', 'role' => 'trainer']);

        // Gói tập mẫu (giá mang tính minh họa)
        $plans = [
            ['name' => 'Gói 1 tháng', 'duration_days' => 30, 'price' => 400000, 'pt_sessions' => 0, 'allow_freeze' => false, 'max_freeze_days' => 0, 'description' => 'Tập tự do 1 tháng'],
            ['name' => 'Gói 3 tháng', 'duration_days' => 90, 'price' => 1100000, 'pt_sessions' => 6, 'allow_freeze' => true, 'max_freeze_days' => 30, 'description' => 'Kèm 6 buổi tập với PT'],
            ['name' => 'Gói 6 tháng', 'duration_days' => 180, 'price' => 2000000, 'pt_sessions' => 12, 'allow_freeze' => true, 'max_freeze_days' => 30, 'description' => 'Kèm 12 buổi tập với PT'],
            ['name' => 'Gói 12 tháng', 'duration_days' => 365, 'price' => 3600000, 'pt_sessions' => 24, 'allow_freeze' => true, 'max_freeze_days' => 30, 'description' => 'Kèm 24 buổi tập với PT'],
        ];
        foreach ($plans as $p) {
            MembershipPlan::create($p);
        }

        // Hội viên mẫu, đã có gói 3 tháng (bắt đầu cách đây 28 ngày)
        $user = User::create(['name' => 'Quốc Duy', 'phone' => '0900000004', 'role' => 'member']);
        $member = Member::create([
            'user_id' => $user->id,
            'member_code' => 'HV0001',
            'qr_code' => 'GYM-DEMO0001',
            'join_date' => now()->subDays(28)->toDateString(),
        ]);
        $plan = MembershipPlan::where('duration_days', 90)->first();
        $start = now()->startOfDay()->subDays(28);
        $ms = Membership::create([
            'member_id' => $member->id,
            'plan_id' => $plan->id,
            'start_date' => $start->toDateString(),
            'end_date' => $start->copy()->addDays($plan->duration_days)->toDateString(),
            'status' => 'active',
            'pt_sessions_left' => $plan->pt_sessions,
        ]);
        Payment::create([
            'membership_id' => $ms->id,
            'amount' => $plan->price,
            'method' => 'cash',
            'paid_at' => $start,
            'received_by' => $reception->id,
        ]);
    }
}
