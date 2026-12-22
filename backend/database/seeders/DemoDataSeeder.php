<?php

namespace Database\Seeders;

use App\Models\CheckIn;
use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * DỮ LIỆU MẪU để thử màn hình Thống kê (không phải số liệu thật).
 * Chạy: php artisan db:seed --class=DemoDataSeeder
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026); // cố định để lần nào chạy cũng ra cùng kết quả
        $reception = User::where('role', 'receptionist')->first();
        $plans = MembershipPlan::all();
        $ho = ['Nguyễn', 'Trần', 'Lê', 'Phạm', 'Huỳnh', 'Võ', 'Đặng', 'Bùi'];
        $ten = ['An', 'Bình', 'Chi', 'Dũng', 'Giang', 'Hà', 'Khoa', 'Lan', 'Minh', 'Nam', 'Oanh', 'Phúc', 'Quân', 'Thảo', 'Vy'];
        $weights = [4, 3, 2, 1]; // 1, 3, 6, 12 tháng: gói ngắn bán nhiều hơn

        for ($i = 1; $i <= 45; $i++) {
            $join = now()->startOfDay()->subDays(mt_rand(1, 170));
            $user = User::create([
                'name' => $ho[array_rand($ho)] . ' ' . $ten[array_rand($ten)],
                'phone' => '09100' . str_pad((string) $i, 5, '0', STR_PAD_LEFT),
                'role' => 'member',
            ]);
            $member = Member::create([
                'user_id' => $user->id,
                'member_code' => 'DM' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'qr_code' => 'GYM-DEMO-' . str_pad((string) $i, 5, '0', STR_PAD_LEFT),
                'join_date' => $join->toDateString(),
            ]);

            // chọn gói theo trọng số
            $r = mt_rand(1, array_sum($weights));
            $idx = 0;
            foreach ($weights as $k => $w) {
                if ($r <= $w) { $idx = $k; break; }
                $r -= $w;
            }
            $plan = $plans[$idx] ?? $plans->first();
            $end = $join->copy()->addDays($plan->duration_days);
            $ms = Membership::create([
                'member_id' => $member->id,
                'plan_id' => $plan->id,
                'start_date' => $join->toDateString(),
                'end_date' => $end->toDateString(),
                'status' => $end->isPast() ? 'expired' : 'active',
                'pt_sessions_left' => $plan->pt_sessions,
            ]);
            Payment::create([
                'membership_id' => $ms->id,
                'amount' => $plan->price,
                'method' => ['cash', 'transfer', 'card'][mt_rand(0, 2)],
                'paid_at' => $join->copy()->setTime(mt_rand(8, 18), mt_rand(0, 59)),
                'received_by' => $reception?->id,
            ]);

            // check-in: tập trung giờ sáng 6-8h và chiều tối 17-20h
            $last = $end->isPast() ? $end : now();
            $days = max(1, $join->diffInDays($last));
            for ($d = 0; $d < $days; $d++) {
                if (mt_rand(1, 100) > 35) { continue; } // khoảng 35% số ngày có đi tập
                $hour = mt_rand(1, 100) <= 70 ? [6, 7, 8, 17, 18, 19, 20][mt_rand(0, 6)] : mt_rand(9, 16);
                $at = $join->copy()->addDays($d)->setTime($hour, mt_rand(0, 59));
                if ($at->isFuture()) { continue; }
                CheckIn::create([
                    'member_id' => $member->id,
                    'membership_id' => $ms->id,
                    'checked_at' => $at,
                    'result' => 'success',
                ]);
            }
        }
    }
}
