<?php

namespace App\Http\Controllers;

use App\Models\ClassRegistration;
use App\Models\ClassSession;
use App\Models\GymClass;
use App\Models\Membership;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClassController extends Controller
{
    private const DAYS_AHEAD = 14;
    private const CANCEL_BEFORE_HOURS = 2; // hủy đăng ký trước giờ học ít nhất 2 giờ

    private function admin(Request $request): void
    {
        abort_unless($request->user()->isAdmin(), 403, 'Chỉ admin được quản lý lớp tập');
    }

    private function member(Request $request)
    {
        abort_unless($request->user()->member, 403, 'Chỉ hội viên mới đăng ký lớp tập');

        return $request->user()->member;
    }

    private function formatSession(ClassSession $s, ?int $memberId, array $counts, array $mine): array
    {
        $count = $counts[$s->id] ?? 0;
        $cap = $s->gymClass->capacity;

        return [
            'id' => $s->id,
            'class_id' => $s->gym_class_id,
            'name' => $s->gymClass->name,
            'description' => $s->gymClass->description,
            'trainer' => $s->gymClass->trainer?->name,
            'date' => $s->start_at->format('Y-m-d'),
            'time' => $s->start_at->format('H:i'),
            'end_time' => $s->end_at->format('H:i'),
            'capacity' => $cap,
            'registered' => $count,
            'full' => $count >= $cap,
            'mine' => in_array($s->id, $mine, true),
            'can_cancel' => in_array($s->id, $mine, true) && now()->addHours(self::CANCEL_BEFORE_HOURS)->lte($s->start_at),
        ];
    }

    // Các buổi học sắp tới trong 14 ngày (hội viên xem và đăng ký)
    public function sessions(Request $request)
    {
        $sessions = ClassSession::with('gymClass.trainer')
            ->where('status', 'scheduled')
            ->whereHas('gymClass', fn ($q) => $q->where('is_active', true))
            ->where('start_at', '>', now())
            ->where('start_at', '<=', now()->addDays(self::DAYS_AHEAD)->endOfDay())
            ->orderBy('start_at')->get();

        $ids = $sessions->pluck('id');
        $counts = ClassRegistration::whereIn('class_session_id', $ids)->where('status', 'registered')
            ->select('class_session_id', DB::raw('count(*) as c'))->groupBy('class_session_id')
            ->pluck('c', 'class_session_id')->map(fn ($c) => (int) $c)->all();
        $mine = [];
        $member = $request->user()->member;
        if ($member) {
            $mine = ClassRegistration::where('member_id', $member->id)->where('status', 'registered')
                ->whereIn('class_session_id', $ids)->pluck('class_session_id')->map(fn ($i) => (int) $i)->all();
        }

        return $sessions->map(fn ($s) => $this->formatSession($s, $member?->id, $counts, $mine))->values();
    }

    // BR08: không vượt sĩ số, không đăng ký trùng, không trùng giờ với lớp khác của chính mình
    public function register(Request $request, ClassSession $session)
    {
        $member = $this->member($request);
        Membership::refreshStatuses();

        DB::transaction(function () use ($member, $session) {
            // khóa dòng buổi học để hai người đăng ký cùng lúc không vượt sĩ số
            $s = ClassSession::with('gymClass')->lockForUpdate()->findOrFail($session->id);
            abort_unless($s->status === 'scheduled' && $s->gymClass->is_active, 422, 'Buổi học này đã bị hủy');
            abort_if(now()->gte($s->start_at), 422, 'Buổi học đã bắt đầu hoặc đã qua');

            $hasPlan = Membership::where('member_id', $member->id)->where('status', 'active')
                ->where('end_date', '>=', $s->start_at->toDateString())->exists();
            abort_unless($hasPlan, 422, 'Bạn cần có gói tập còn hiệu lực để đăng ký lớp');

            $reg = ClassRegistration::where('class_session_id', $s->id)->where('member_id', $member->id)->first();
            abort_if($reg && $reg->status === 'registered', 422, 'Bạn đã đăng ký buổi học này');

            $clash = ClassRegistration::where('member_id', $member->id)->where('status', 'registered')
                ->whereHas('session', fn ($q) => $q->where('status', 'scheduled')->where('start_at', '<', $s->end_at)->where('end_at', '>', $s->start_at))
                ->exists();
            abort_if($clash, 422, 'Bạn đã có lớp khác trùng giờ này');

            $count = ClassRegistration::where('class_session_id', $s->id)->where('status', 'registered')->count();
            abort_if($count >= $s->gymClass->capacity, 422, 'Lớp đã đủ sĩ số');

            if ($reg) {
                $reg->update(['status' => 'registered', 'cancelled_at' => null]);
            } else {
                ClassRegistration::create(['class_session_id' => $s->id, 'member_id' => $member->id]);
            }
        });

        return response()->json(['message' => 'Đã đăng ký lớp'], 201);
    }

    public function cancelRegistration(Request $request, ClassSession $session)
    {
        $member = $this->member($request);
        $reg = ClassRegistration::where('class_session_id', $session->id)->where('member_id', $member->id)
            ->where('status', 'registered')->first();
        abort_unless($reg, 404, 'Bạn chưa đăng ký buổi học này');
        abort_if(now()->addHours(self::CANCEL_BEFORE_HOURS)->gt($session->start_at), 422, 'Chỉ hủy đăng ký trước giờ học ít nhất ' . self::CANCEL_BEFORE_HOURS . ' giờ');
        $reg->update(['status' => 'cancelled', 'cancelled_at' => now()]);

        return ['message' => 'Đã hủy đăng ký'];
    }

    // ---- Quản trị ----

    public function index(Request $request)
    {
        $this->admin($request);

        return GymClass::with(['trainer', 'sessions' => fn ($q) => $q->where('start_at', '>=', now()->startOfDay())->orderBy('start_at')])
            ->orderByDesc('id')->get()->map(function ($c) {
                $counts = ClassRegistration::whereIn('class_session_id', $c->sessions->pluck('id'))->where('status', 'registered')
                    ->select('class_session_id', DB::raw('count(*) as n'))->groupBy('class_session_id')->pluck('n', 'class_session_id');

                return [
                    'id' => $c->id, 'name' => $c->name, 'description' => $c->description, 'capacity' => $c->capacity,
                    'is_active' => $c->is_active, 'trainer_id' => $c->trainer_id, 'trainer' => $c->trainer?->name,
                    'sessions' => $c->sessions->map(fn ($s) => [
                        'id' => $s->id, 'date' => $s->start_at->format('Y-m-d'), 'time' => $s->start_at->format('H:i'),
                        'status' => $s->status, 'registered' => (int) ($counts[$s->id] ?? 0),
                    ])->values(),
                ];
            });
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'capacity' => ['required', 'integer', 'between:1,200'],
            'trainer_id' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    private function checkTrainer(?int $id): void
    {
        if ($id) {
            abort_unless(User::where('role', 'trainer')->where('id', $id)->exists(), 422, 'Huấn luyện viên không tồn tại');
        }
    }

    public function store(Request $request)
    {
        $this->admin($request);
        $data = $request->validate($this->rules(), ['name.required' => 'Vui lòng nhập tên lớp', 'capacity.required' => 'Vui lòng nhập sĩ số tối đa']);
        $this->checkTrainer($data['trainer_id'] ?? null);

        return response()->json(GymClass::create($data), 201);
    }

    public function update(Request $request, GymClass $gymClass)
    {
        $this->admin($request);
        $data = $request->validate($this->rules());
        $this->checkTrainer($data['trainer_id'] ?? null);
        $gymClass->update($data);

        return $gymClass->fresh();
    }

    public function addSession(Request $request, GymClass $gymClass)
    {
        $this->admin($request);
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'minutes' => ['nullable', 'integer', 'between:30,180'],
        ]);
        $start = Carbon::createFromFormat('Y-m-d H:i', $data['date'] . ' ' . $data['time']);
        abort_if($start->lte(now()), 422, 'Buổi học phải ở thời điểm sau hiện tại');
        $exists = ClassSession::where('gym_class_id', $gymClass->id)->where('start_at', $start)->where('status', 'scheduled')->exists();
        abort_if($exists, 422, 'Lớp này đã có buổi vào giờ đó');

        $s = ClassSession::create([
            'gym_class_id' => $gymClass->id,
            'start_at' => $start,
            'end_at' => $start->copy()->addMinutes($data['minutes'] ?? 60),
        ]);

        return response()->json($s, 201);
    }

    public function cancelSession(Request $request, ClassSession $session)
    {
        $this->admin($request);
        DB::transaction(function () use ($session) {
            $session->update(['status' => 'cancelled']);
            ClassRegistration::where('class_session_id', $session->id)->where('status', 'registered')
                ->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        });

        return ['message' => 'Đã hủy buổi học'];
    }
}
