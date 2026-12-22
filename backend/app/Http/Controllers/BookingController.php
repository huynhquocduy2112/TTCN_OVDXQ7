<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Membership;
use App\Models\TrainerAvailability;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    // Khung giờ tập PT (mỗi buổi 60 phút), đặt trước tối đa 14 ngày
    private const HOURS = [6, 7, 8, 9, 17, 18, 19, 20];
    private const MAX_DAYS_AHEAD = 14;
    private const MIN_LEAD_HOURS = 2;      // BR06: đặt trước tối thiểu 2 giờ
    private const REFUND_BEFORE_HOURS = 12; // BR07: hủy trước giờ hẹn >= 12 giờ thì hoàn lượt PT

    // pending = chờ PT duyệt (đã giữ chỗ), booked = PT đã duyệt
    private const ACTIVE = ['pending', 'booked'];

    private function member(Request $request)
    {
        abort_unless($request->user()->member, 403, 'Chỉ hội viên mới đặt lịch PT');

        return $request->user()->member;
    }

    private function format(Booking $b): array
    {
        return [
            'id' => $b->id,
            'status' => $b->status,
            'date' => $b->start_at->format('Y-m-d'),
            'time' => $b->start_at->format('H:i'),
            'trainer' => ['id' => $b->trainer_id, 'name' => $b->trainer?->name, 'specialty' => $b->trainer?->specialty],
            'can_cancel' => in_array($b->status, self::ACTIVE, true) && now()->lt($b->start_at),
            // chưa được PT duyệt thì hủy luôn được hoàn buổi; đã duyệt thì theo BR07
            'refundable' => $b->status === 'pending' || ($b->status === 'booked' && now()->addHours(self::REFUND_BEFORE_HOURS)->lte($b->start_at)),
        ];
    }

    // Danh sách huấn luyện viên
    public function trainers()
    {
        return User::where('role', 'trainer')->where('status', 'active')->orderBy('name')
            ->get(['id', 'name', 'specialty']);
    }

    // Các khung giờ của 1 HLV trong 1 ngày, đánh dấu giờ đã có người đặt
    public function slots(Request $request, User $trainer)
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);
        abort_unless($trainer->role === 'trainer', 404);

        $day = Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay();
        $taken = Booking::where('trainer_id', $trainer->id)->whereIn('status', self::ACTIVE)
            ->whereBetween('start_at', [$day, $day->copy()->endOfDay()])->get()
            ->map(fn ($b) => (int) $b->start_at->format('G'))->all();

        // giờ hội viên đã có lịch với HLV khác
        $mine = [];
        if ($request->user()->member) {
            $mine = Booking::where('member_id', $request->user()->member->id)->whereIn('status', self::ACTIVE)
                ->whereBetween('start_at', [$day, $day->copy()->endOfDay()])->get()
                ->map(fn ($b) => (int) $b->start_at->format('G'))->all();
        }

        // khung giờ PT đã khai báo là rảnh vào thứ này
        $open = TrainerAvailability::where('trainer_id', $trainer->id)->where('weekday', $day->dayOfWeekIso)->pluck('hour')->map(fn ($h) => (int) $h)->all();

        return collect(self::HOURS)->map(function ($h) use ($day, $taken, $mine, $open) {
            $start = $day->copy()->setTime($h, 0);
            $reason = null;
            if (! in_array($h, $open, true)) {
                $reason = 'off';
            } elseif ($start->lte(now()->addHours(self::MIN_LEAD_HOURS))) {
                $reason = 'past';
            } elseif (in_array($h, $taken, true)) {
                $reason = 'full';
            } elseif (in_array($h, $mine, true)) {
                $reason = 'busy';
            }

            return ['time' => sprintf('%02d:00', $h), 'available' => $reason === null, 'reason' => $reason];
        })->values();
    }

    public function mine(Request $request)
    {
        $member = $this->member($request);

        return Booking::with('trainer')->where('member_id', $member->id)
            ->where('start_at', '>=', now()->subDays(30))
            ->orderBy('start_at')->get()->map(fn ($b) => $this->format($b));
    }

    public function store(Request $request)
    {
        $member = $this->member($request);
        $data = $request->validate([
            'trainer_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
        ], ['trainer_id.required' => 'Vui lòng chọn huấn luyện viên', 'time.required' => 'Vui lòng chọn giờ tập']);

        $trainer = User::where('role', 'trainer')->where('status', 'active')->find($data['trainer_id']);
        abort_unless($trainer, 422, 'Huấn luyện viên không tồn tại');

        $start = Carbon::createFromFormat('Y-m-d H:i', $data['date'] . ' ' . $data['time']);
        if (! in_array((int) $start->format('G'), self::HOURS, true) || $start->minute !== 0) {
            return response()->json(['message' => 'Khung giờ này không nhận đặt lịch'], 422);
        }
        if ($start->lte(now()->addHours(self::MIN_LEAD_HOURS))) {
            return response()->json(['message' => 'Không thể đặt giờ đã qua hoặc quá gần'], 422);
        }
        if ($start->gt(now()->addDays(self::MAX_DAYS_AHEAD)->endOfDay())) {
            return response()->json(['message' => 'Chỉ đặt lịch trước tối đa ' . self::MAX_DAYS_AHEAD . ' ngày'], 422);
        }

        $offered = TrainerAvailability::where('trainer_id', $trainer->id)->where('weekday', $start->dayOfWeekIso)->where('hour', (int) $start->format('G'))->exists();
        if (! $offered) {
            return response()->json(['message' => 'Huấn luyện viên không nhận lịch vào khung giờ này'], 422);
        }

        Membership::refreshStatuses();

        try {
            $booking = DB::transaction(function () use ($member, $trainer, $start) {
                // khóa dòng gói tập để 2 request cùng lúc không trừ buổi PT hai lần
                $ms = Membership::where('member_id', $member->id)->where('status', 'active')
                    ->where('end_date', '>=', $start->toDateString())
                    ->orderBy('end_date')->lockForUpdate()->first();
                abort_unless($ms, 422, 'Bạn cần có gói tập còn hiệu lực vào ngày này để đặt lịch PT');
                abort_if($ms->pt_sessions_left < 1, 422, 'Gói của bạn đã hết buổi PT');

                $clash = Booking::where('member_id', $member->id)->whereIn('status', self::ACTIVE)->where('start_at', $start)->exists();
                abort_if($clash, 422, 'Bạn đã có lịch PT vào giờ này');

                $ms->decrement('pt_sessions_left');

                return Booking::create([
                    'member_id' => $member->id,
                    'membership_id' => $ms->id,
                    'trainer_id' => $trainer->id,
                    'start_at' => $start,
                    'end_at' => $start->copy()->addHour(),
                    'status' => 'pending',
                    'slot_key' => $trainer->id . '|' . $start->format('Y-m-d H:i'),
                ]);
            });
        } catch (QueryException $e) {
            // chỉ xử lý lỗi trùng khóa duy nhất slot_key (MySQL 1062, SQLite 19): có người khác vừa đặt trước
            if (! in_array($e->errorInfo[1] ?? null, [1062, 19], true)) {
                throw $e;
            }

            return response()->json(['message' => 'Khung giờ này vừa có người đặt, vui lòng chọn giờ khác'], 409);
        }

        return response()->json($this->format($booking->load('trainer')), 201);
    }

    // Lịch dạy của huấn luyện viên đang đăng nhập (từ đầu hôm nay trở đi)
    public function trainerSchedule(Request $request)
    {
        abort_unless($request->user()->isTrainer(), 403, 'Chỉ huấn luyện viên được xem lịch dạy');

        return Booking::with('member.user')->where('trainer_id', $request->user()->id)
            ->whereIn('status', self::ACTIVE)->where('start_at', '>=', now()->startOfDay())
            ->orderBy('start_at')->get()->map(fn ($b) => [
                'id' => $b->id,
                'status' => $b->status,
                'date' => $b->start_at->format('Y-m-d'),
                'time' => $b->start_at->format('H:i'),
                'member' => ['name' => $b->member?->user?->name, 'code' => $b->member?->member_code],
            ]);
    }

    public function cancel(Request $request, Booking $booking)
    {
        $member = $this->member($request);
        abort_unless($booking->member_id === $member->id, 403, 'Bạn không có quyền với lịch này');
        abort_unless(in_array($booking->status, self::ACTIVE, true), 422, 'Lịch này đã được hủy hoặc bị từ chối');

        if (now()->gte($booking->start_at)) {
            return response()->json(['message' => 'Lịch này đã đến giờ hoặc đã qua, không thể hủy'], 422);
        }
        // BR07: hủy trước giờ hẹn từ 12 giờ trở lên thì hoàn lượt PT, hủy muộn hơn thì mất lượt
        $refund = $booking->status === 'pending' || now()->addHours(self::REFUND_BEFORE_HOURS)->lte($booking->start_at);

        DB::transaction(function () use ($booking, $refund) {
            $booking->update(['status' => 'cancelled', 'slot_key' => null, 'cancelled_at' => now()]);
            if ($refund) {
                Membership::where('id', $booking->membership_id)->increment('pt_sessions_left');
            }
        });

        $out = $this->format($booking->fresh('trainer'));
        $out['refunded'] = $refund;

        return $out;
    }

    // UC09: PT duyệt yêu cầu đặt lịch
    public function approve(Request $request, Booking $booking)
    {
        abort_unless($request->user()->isTrainer() && $booking->trainer_id === $request->user()->id, 403, 'Bạn không có quyền với lịch này');
        abort_unless($booking->status === 'pending', 422, 'Lịch này không còn ở trạng thái chờ duyệt');
        abort_if(now()->gte($booking->start_at), 422, 'Lịch này đã qua giờ hẹn');
        $booking->update(['status' => 'booked']);

        return ['id' => $booking->id, 'status' => 'booked'];
    }

    // UC09: PT từ chối, trả lại buổi PT và nhả khung giờ
    public function reject(Request $request, Booking $booking)
    {
        abort_unless($request->user()->isTrainer() && $booking->trainer_id === $request->user()->id, 403, 'Bạn không có quyền với lịch này');
        abort_unless($booking->status === 'pending', 422, 'Lịch này không còn ở trạng thái chờ duyệt');
        DB::transaction(function () use ($booking) {
            $booking->update(['status' => 'rejected', 'slot_key' => null, 'cancelled_at' => now()]);
            Membership::where('id', $booking->membership_id)->increment('pt_sessions_left');
        });

        return ['id' => $booking->id, 'status' => 'rejected'];
    }

    // Lịch rảnh của PT đang đăng nhập: { "1": [6,7,...], ... } theo thứ (1 = Thứ Hai)
    public function availability(Request $request)
    {
        abort_unless($request->user()->isTrainer(), 403, 'Chỉ huấn luyện viên khai báo lịch rảnh');
        $out = [];
        foreach (TrainerAvailability::where('trainer_id', $request->user()->id)->orderBy('hour')->get() as $a) {
            $out[$a->weekday][] = (int) $a->hour;
        }

        return ['hours' => self::HOURS, 'days' => (object) $out];
    }

    public function saveAvailability(Request $request)
    {
        abort_unless($request->user()->isTrainer(), 403, 'Chỉ huấn luyện viên khai báo lịch rảnh');
        $data = $request->validate([
            'slots' => ['present', 'array'],
            'slots.*.weekday' => ['required', 'integer', 'between:1,7'],
            'slots.*.hour' => ['required', 'integer', 'in:' . implode(',', self::HOURS)],
        ]);
        $id = $request->user()->id;
        DB::transaction(function () use ($data, $id) {
            TrainerAvailability::where('trainer_id', $id)->delete();
            $seen = [];
            foreach ($data['slots'] as $s) {
                $k = $s['weekday'] . '-' . $s['hour'];
                if (isset($seen[$k])) {
                    continue;
                }
                $seen[$k] = 1;
                TrainerAvailability::create(['trainer_id' => $id, 'weekday' => $s['weekday'], 'hour' => $s['hour']]);
            }
        });

        return $this->availability($request);
    }
}
