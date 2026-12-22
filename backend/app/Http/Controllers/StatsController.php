<?php

namespace App\Http\Controllers;

use App\Models\CheckIn;
use App\Models\Member;
use App\Models\Membership;
use App\Models\Payment;
use Illuminate\Http\Request;

class StatsController extends Controller
{
    // Thống kê cho quản trị viên: doanh thu, hội viên, gói bán chạy, giờ cao điểm
    public function index(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Chỉ quản trị viên được xem thống kê');
        Membership::refreshStatuses();

        $monthStart = now()->startOfMonth();

        // Doanh thu 6 tháng gần nhất (gom bằng PHP để chạy được trên mọi loại CSDL)
        $payments = Payment::where('status', 'success')
            ->where('paid_at', '>=', now()->startOfMonth()->subMonths(5))
            ->get(['amount', 'paid_at']);
        $byMonth = $payments->groupBy(fn ($p) => $p->paid_at->format('Y-m'))->map(fn ($g) => (int) $g->sum('amount'));
        $revenue = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->startOfMonth()->subMonths($i);
            $revenue[] = ['label' => 'T' . $m->format('n'), 'value' => $byMonth[$m->format('Y-m')] ?? 0];
        }

        // Giờ cao điểm: số lượt check-in thành công theo giờ, 30 ngày gần nhất
        $byHour = CheckIn::where('result', 'success')
            ->where('checked_at', '>=', now()->subDays(30))
            ->get(['checked_at'])
            ->groupBy(fn ($c) => (int) $c->checked_at->format('G'))
            ->map->count();
        $hours = [];
        for ($h = 5; $h <= 22; $h++) {
            $hours[] = ['hour' => $h, 'count' => $byHour[$h] ?? 0];
        }

        // Gói bán chạy (tính các gói đã thanh toán, tức không pending/cancelled)
        $plans = Membership::with('plan')
            ->whereNotIn('status', ['pending', 'cancelled'])
            ->get()
            ->groupBy('plan_id')
            ->map(fn ($g) => ['name' => $g->first()->plan->name, 'count' => $g->count()])
            ->sortByDesc('count')->values();

        $today = now()->toDateString();

        return [
            'revenue_this_month' => (int) Payment::where('status', 'success')->where('paid_at', '>=', $monthStart)->sum('amount'),
            'revenue_last_month' => (int) Payment::where('status', 'success')
                ->whereBetween('paid_at', [$monthStart->copy()->subMonth(), $monthStart])->sum('amount'),
            'new_members_this_month' => Member::where('join_date', '>=', $monthStart->toDateString())->count(),
            'total_members' => Member::count(),
            'active_memberships' => Membership::whereIn('status', ['active', 'frozen'])->count(),
            'expiring_soon' => Membership::where('status', 'active')
                ->whereBetween('end_date', [$today, now()->addDays(7)->toDateString()])->count(),
            'checkins_today' => CheckIn::where('result', 'success')->whereDate('checked_at', $today)->count(),
            'revenue' => $revenue,
            'hours' => $hours,
            'plans' => $plans,
        ];
    }
}
