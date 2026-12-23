<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipFreeze;
use App\Models\MembershipPlan;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MembershipController extends Controller
{
    // Hội viên thao tác trên chính mình; lễ tân / admin chỉ định member_id
    private function memberOf(Request $request, $memberId = null): Member
    {
        $user = $request->user();
        if ($user->isStaff() && $memberId) {
            return Member::findOrFail($memberId);
        }
        abort_unless($user->member, 403, 'Tài khoản này không phải hội viên');

        return $user->member;
    }

    private function canTouch(Request $request, Membership $membership): void
    {
        $user = $request->user();
        abort_unless($user->isStaff() || $user->member?->id === $membership->member_id, 403, 'Bạn không có quyền với gói này');
    }

    public function mine(Request $request)
    {
        Membership::refreshStatuses();

        return $this->memberOf($request)->memberships()->with('plan')->latest('id')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:membership_plans,id'],
            'member_id' => ['nullable', 'integer'],
        ], ['plan_id.required' => 'Vui lòng chọn gói tập']);

        $member = $this->memberOf($request, $data['member_id'] ?? null);
        $plan = MembershipPlan::where('is_active', true)->findOrFail($data['plan_id']);

        if ($member->memberships()->where('status', 'pending')->exists()) {
            return response()->json(['message' => 'Đang có một đăng ký chờ thanh toán. Hãy thanh toán hoặc hủy trước khi đăng ký thêm.'], 422);
        }

        $membership = $member->memberships()->create([
            'plan_id' => $plan->id,
            'status' => 'pending',
            'pt_sessions_left' => $plan->pt_sessions,
        ]);

        return response()->json($membership->load('plan'), 201);
    }

    public function cancel(Request $request, Membership $membership)
    {
        $this->canTouch($request, $membership);
        if ($membership->status !== 'pending') {
            return response()->json(['message' => 'Chỉ hủy được đăng ký đang chờ thanh toán'], 422);
        }
        $membership->update(['status' => 'cancelled']);

        return response()->json(['message' => 'Đã hủy đăng ký']);
    }

    // Lễ tân thu phí và kích hoạt. Nếu hội viên còn gói thì gói mới được xếp hàng
    // và bắt đầu ngay sau ngày hết hạn của gói hiện tại (gia hạn cộng dồn).
    public function pay(Request $request, Membership $membership)
    {
        abort_unless($request->user()->isStaff(), 403, 'Chỉ lễ tân hoặc admin được thu phí');
        $data = $request->validate(['method' => ['required', 'in:cash,transfer,card,other']], ['method.required' => 'Vui lòng chọn hình thức thanh toán']);

        if ($membership->status !== 'pending') {
            return response()->json(['message' => 'Đăng ký này không ở trạng thái chờ thanh toán'], 422);
        }

        Membership::refreshStatuses();

        return DB::transaction(function () use ($request, $membership, $data) {
            $plan = $membership->plan;
            $today = now()->startOfDay();

            $current = Membership::where('member_id', $membership->member_id)
                ->whereIn('status', ['active', 'frozen', 'queued'])
                ->orderByDesc('end_date')
                ->first();

            $start = ($current && $current->end_date && $current->end_date->gte($today))
                ? $current->end_date->copy()->addDay()
                : $today->copy();
            $end = $start->copy()->addDays($plan->duration_days);

            $membership->update([
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'status' => $start->lte($today) ? 'active' : 'queued',
            ]);

            Payment::create([
                'membership_id' => $membership->id,
                'amount' => $plan->price,
                'method' => $data['method'],
                'paid_at' => now(),
                'received_by' => $request->user()->id,
            ]);

            return $membership->fresh()->load('plan');
        });
    }

    public function freeze(Request $request, Membership $membership)
    {
        $this->canTouch($request, $membership);
        $data = $request->validate([
            'days' => ['required', 'integer', 'min:7'],
            'reason' => ['nullable', 'string', 'max:255'],
        ], ['days.required' => 'Vui lòng nhập số ngày bảo lưu', 'days.min' => 'Mỗi lần bảo lưu tối thiểu 7 ngày']);

        Membership::refreshStatuses();
        $membership->refresh();
        $plan = $membership->plan;

        if ($membership->status !== 'active') {
            return response()->json(['message' => 'Chỉ bảo lưu được gói đang hoạt động'], 422);
        }
        if (!$plan->allow_freeze || $plan->duration_days < 90) {
            return response()->json(['message' => 'Gói này không hỗ trợ bảo lưu (chỉ áp dụng cho gói từ 3 tháng)'], 422);
        }
        $left = $plan->max_freeze_days - $membership->frozen_days_used;
        if ($data['days'] > $left) {
            return response()->json(['message' => "Gói này chỉ còn $left ngày bảo lưu"], 422);
        }

        return DB::transaction(function () use ($membership, $data) {
            $today = now()->startOfDay();
            $days = (int) $data['days'];

            MembershipFreeze::create([
                'membership_id' => $membership->id,
                'start_date' => $today->toDateString(),
                'end_date' => $today->copy()->addDays($days)->toDateString(),
                'days' => $days,
                'reason' => $data['reason'] ?? null,
            ]);

            $membership->update([
                'status' => 'frozen',
                'frozen_days_used' => $membership->frozen_days_used + $days,
                'end_date' => $membership->end_date->copy()->addDays($days)->toDateString(),
            ]);

            // BR03: trong kỳ bảo lưu không có lịch PT -> hủy các lịch PT trong kỳ và hoàn lại buổi
            $inFreeze = Booking::where('membership_id', $membership->id)->whereIn('status', ['pending', 'booked'])
                ->where('start_at', '>=', now())
                ->where('start_at', '<', $today->copy()->addDays($days)->endOfDay())->get();
            foreach ($inFreeze as $b) {
                $b->update(['status' => 'cancelled', 'slot_key' => null, 'cancelled_at' => now()]);
            }
            if ($inFreeze->count() > 0) {
                $membership->increment('pt_sessions_left', $inFreeze->count());
            }

            // BR03: đăng ký lớp nhóm có giờ học trong kỳ bảo lưu cũng tự hủy
            \App\Models\ClassRegistration::where('member_id', $membership->member_id)->where('status', 'registered')
                ->whereHas('session', fn ($q) => $q->where('start_at', '>=', now())->where('start_at', '<', $today->copy()->addDays($days)->endOfDay()))
                ->update(['status' => 'cancelled', 'cancelled_at' => now()]);

            // Gói xếp hàng phía sau cũng dời tương ứng
            Membership::where('member_id', $membership->member_id)->where('status', 'queued')->get()->each(function ($q) use ($days) {
                $q->update([
                    'start_date' => $q->start_date->copy()->addDays($days)->toDateString(),
                    'end_date' => $q->end_date->copy()->addDays($days)->toDateString(),
                ]);
            });

            return $membership->fresh()->load('plan');
        });
    }

    // UC08: kết thúc bảo lưu sớm. Những ngày bảo lưu chưa dùng được trả lại: ngày hết hạn lùi về tương ứng.
    public function unfreeze(Request $request, Membership $membership)
    {
        $this->canTouch($request, $membership);
        Membership::refreshStatuses();
        $membership->refresh();

        if ($membership->status !== 'frozen') {
            return response()->json(['message' => 'Gói này không ở trạng thái bảo lưu'], 422);
        }
        $freeze = MembershipFreeze::where('membership_id', $membership->id)->where('status', 'active')->latest('id')->first();
        if (!$freeze) {
            return response()->json(['message' => 'Không tìm thấy kỳ bảo lưu đang diễn ra'], 422);
        }

        return DB::transaction(function () use ($membership, $freeze) {
            $today = now()->startOfDay();
            $unused = max(0, (int) $today->diffInDays($freeze->end_date->copy()->startOfDay(), false));

            $freeze->update([
                'end_date' => $today->toDateString(),
                'days' => max(0, $freeze->days - $unused),
                'status' => 'finished',
            ]);
            $membership->update([
                'status' => 'active',
                'frozen_days_used' => max(0, $membership->frozen_days_used - $unused),
                'end_date' => $membership->end_date->copy()->subDays($unused)->toDateString(),
            ]);
            if ($unused > 0) {
                Membership::where('member_id', $membership->member_id)->where('status', 'queued')->get()->each(function ($q) use ($unused) {
                    $q->update([
                        'start_date' => $q->start_date->copy()->subDays($unused)->toDateString(),
                        'end_date' => $q->end_date->copy()->subDays($unused)->toDateString(),
                    ]);
                });
            }

            return $membership->fresh()->load('plan');
        });
    }
}
