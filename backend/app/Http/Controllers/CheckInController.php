<?php

namespace App\Http\Controllers;

use App\Models\CheckIn;
use App\Models\Member;
use App\Models\Membership;
use Illuminate\Http\Request;

class CheckInController extends Controller
{
    // Lễ tân quét mã QR hoặc nhập mã hội viên
    public function store(Request $request)
    {
        abort_unless($request->user()->isStaff(), 403, 'Chỉ lễ tân hoặc admin được check-in');
        $data = $request->validate(['code' => ['required', 'string', 'max:64']], ['code.required' => 'Vui lòng nhập hoặc quét mã']);

        Membership::refreshStatuses();

        $code = trim($data['code']);
        $member = Member::with('user')
            ->where('member_code', strtoupper($code))
            ->orWhere('qr_code', $code)
            ->first();

        if (!$member) {
            return response()->json(['ok' => false, 'message' => 'Mã không hợp lệ hoặc không tồn tại'], 404);
        }

        $today = now()->toDateString();
        $current = $member->memberships()->with('plan')
            ->where('status', 'active')->where('end_date', '>=', $today)
            ->latest('id')->first();

        $info = ['name' => $member->user->name, 'member_code' => $member->member_code];

        if (!$current) {
            $last = $member->memberships()->latest('id')->first();
            $reason = match (true) {
                $last?->status === 'frozen' => 'Gói đang bảo lưu',
                $last?->status === 'pending' => 'Gói chưa thanh toán',
                default => 'Gói đã hết hạn hoặc chưa đăng ký',
            };
            CheckIn::create([
                'member_id' => $member->id,
                'membership_id' => $last?->id,
                'checked_at' => now(),
                'checked_by' => $request->user()->id,
                'result' => 'rejected',
                'reason' => $reason,
            ]);

            return response()->json(['ok' => false, 'message' => $reason, 'member' => $info], 422);
        }

        // Chống quét trùng trong 5 phút
        $dup = CheckIn::where('member_id', $member->id)->where('result', 'success')
            ->where('checked_at', '>=', now()->subMinutes(5))->latest('checked_at')->first();
        if ($dup) {
            return response()->json([
                'ok' => true,
                'duplicate' => true,
                'message' => 'Hội viên đã check-in lúc ' . $dup->checked_at->format('H:i') . ', không ghi thêm',
                'member' => $info,
            ]);
        }

        CheckIn::create([
            'member_id' => $member->id,
            'membership_id' => $current->id,
            'checked_at' => now(),
            'checked_by' => $request->user()->id,
            'result' => 'success',
        ]);

        return response()->json([
            'ok' => true,
            'duplicate' => false,
            'message' => 'Check-in thành công',
            'member' => $info + [
                'plan' => $current->plan->name,
                'end_date' => $current->end_date->format('Y-m-d'),
                'days_left' => (int) now()->startOfDay()->diffInDays($current->end_date),
            ],
        ], 201);
    }

    public function mine(Request $request)
    {
        abort_unless($request->user()->member, 403, 'Tài khoản này không phải hội viên');

        return $this->listFor($request->user()->member->id);
    }

    public function forMember(Request $request, Member $member)
    {
        abort_unless($request->user()->isStaff(), 403, 'Không có quyền xem');

        return $this->listFor($member->id);
    }

    private function listFor(int $memberId)
    {
        return CheckIn::where('member_id', $memberId)->latest('checked_at')->limit(20)
            ->get(['id', 'checked_at', 'result', 'reason']);
    }
}
