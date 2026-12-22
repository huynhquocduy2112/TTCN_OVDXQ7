<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Membership;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    // Lễ tân / admin tìm hội viên theo tên, số điện thoại hoặc mã
    public function index(Request $request)
    {
        abort_unless($request->user()->isStaff() || $request->user()->isTrainer(), 403, 'Không có quyền xem danh sách hội viên');
        Membership::refreshStatuses();

        $q = trim((string) $request->query('q', ''));

        return Member::with('user')
            ->when($q !== '', function ($query) use ($q) {
                $query->where('member_code', 'like', "%$q%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%$q%")->orWhere('phone', 'like', "%$q%"));
            })
            ->orderByDesc('id')->limit(30)->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'member_code' => $m->member_code,
                'name' => $m->user->name,
                'phone' => $m->user->phone,
                'membership' => $m->currentMembership(),
                'pending' => $m->memberships()->with('plan')->where('status', 'pending')->latest('id')->first(),
            ]);
    }
}
