<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Membership;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    // Thông báo của hội viên, tính trực tiếp từ dữ liệu hiện có (không cần bảng riêng)
    public function mine(Request $request)
    {
        $member = $request->user()->member;
        if (! $member) {
            return [];
        }
        Membership::refreshStatuses();
        $list = [];

        $active = $member->memberships()->with('plan')->whereIn('status', ['active', 'frozen'])->orderBy('end_date', 'desc')->first();
        if ($active && $active->status === 'active') {
            $left = (int) now()->startOfDay()->diffInDays($active->end_date, false);
            $hasNext = $member->memberships()->whereIn('status', ['queued', 'pending'])->exists();
            if ($left >= 0 && $left <= 7 && ! $hasNext) {
                $list[] = ['type' => 'warn', 'title' => 'Gói tập sắp hết hạn',
                    'text' => $left === 0 ? "{$active->plan->name} hết hạn hôm nay. Hãy gia hạn để không bị gián đoạn."
                        : "{$active->plan->name} còn {$left} ngày. Hãy gia hạn để không bị gián đoạn."];
            }
            if ($active->pt_sessions_left > 0 && $left >= 0 && $left <= 14) {
                $list[] = ['type' => 'info', 'title' => 'Còn buổi PT chưa dùng',
                    'text' => "Bạn còn {$active->pt_sessions_left} buổi PT, hãy đặt lịch trước khi gói hết hạn."];
            }
        } elseif ($active) {
            $list[] = ['type' => 'info', 'title' => 'Gói đang bảo lưu', 'text' => 'Gói tập của bạn đang được bảo lưu và sẽ tự chạy lại khi hết thời gian bảo lưu.'];
        } elseif (! $member->memberships()->whereIn('status', ['pending', 'queued'])->exists()) {
            $list[] = ['type' => 'warn', 'title' => 'Bạn chưa có gói tập', 'text' => 'Chọn một gói tập để bắt đầu luyện tập.'];
        }

        $pending = $member->memberships()->with('plan')->where('status', 'pending')->first();
        if ($pending) {
            $list[] = ['type' => 'warn', 'title' => 'Gói chờ thanh toán', 'text' => "{$pending->plan->name} đang chờ thanh toán tại quầy lễ tân."];
        }

        $next = Booking::with('trainer')->where('member_id', $member->id)->where('status', 'booked')
            ->whereBetween('start_at', [now(), now()->addDay()])->orderBy('start_at')->first();
        if ($next) {
            $list[] = ['type' => 'info', 'title' => 'Sắp đến buổi tập PT',
                'text' => 'Lúc ' . $next->start_at->format('H:i') . ' ' . ($next->start_at->isToday() ? 'hôm nay' : 'ngày mai') . " với PT {$next->trainer?->name}."];
        }

        $waiting = Booking::with('trainer')->where('member_id', $member->id)->where('status', 'pending')->where('start_at', '>', now())->count();
        if ($waiting > 0) {
            $list[] = ['type' => 'info', 'title' => 'Lịch PT chờ duyệt', 'text' => "Bạn có $waiting lịch PT đang chờ huấn luyện viên xác nhận."];
        }

        return $list;
    }
}
