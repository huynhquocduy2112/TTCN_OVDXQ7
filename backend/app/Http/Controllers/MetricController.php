<?php

namespace App\Http\Controllers;

use App\Models\BodyMetric;
use App\Models\Member;
use Illuminate\Http\Request;

class MetricController extends Controller
{
    private function payload(Member $member): array
    {
        $rows = BodyMetric::where('member_id', $member->id)->orderByDesc('measured_at')->orderByDesc('id')->limit(12)->get();
        $latest = $rows->first();

        return [
            'latest' => $latest ? $latest->toArray() + ['label' => BodyMetric::label($latest->bmi)] : null,
            'history' => $rows->reverse()->values()->map(fn ($r) => [
                'id' => $r->id, 'measured_at' => $r->measured_at->format('Y-m-d'),
                'weight_kg' => $r->weight_kg, 'bmi' => $r->bmi, 'body_fat' => $r->body_fat,
            ]),
        ];
    }

    // Hội viên xem chỉ số của mình
    public function mine(Request $request)
    {
        $member = $request->user()->member;
        abort_unless($member, 403, 'Tài khoản này không phải hội viên');

        return $this->payload($member);
    }

    // PT / lễ tân / admin xem chỉ số của một hội viên
    public function forMember(Request $request, Member $member)
    {
        $u = $request->user();
        abort_unless($u->isStaff() || $u->isTrainer(), 403, 'Không có quyền xem chỉ số');

        return $this->payload($member);
    }

    // PT / lễ tân / admin nhập lần đo mới
    public function store(Request $request, Member $member)
    {
        $u = $request->user();
        abort_unless($u->isStaff() || $u->isTrainer(), 403, 'Không có quyền nhập chỉ số');
        $data = $request->validate([
            'weight_kg' => ['required', 'numeric', 'between:20,300'],
            'height_cm' => ['required', 'numeric', 'between:100,250'],
            'body_fat' => ['nullable', 'numeric', 'between:3,60'],
            'note' => ['nullable', 'string', 'max:200'],
        ], [
            'weight_kg.required' => 'Vui lòng nhập cân nặng', 'weight_kg.between' => 'Cân nặng phải từ 20 đến 300 kg',
            'height_cm.required' => 'Vui lòng nhập chiều cao', 'height_cm.between' => 'Chiều cao phải từ 100 đến 250 cm',
            'body_fat.between' => 'Tỷ lệ mỡ phải từ 3 đến 60%',
        ]);

        BodyMetric::create($data + [
            'member_id' => $member->id,
            'measured_at' => now()->toDateString(),
            'bmi' => BodyMetric::bmi((float) $data['weight_kg'], (float) $data['height_cm']),
            'recorded_by' => $u->id,
        ]);

        return response()->json($this->payload($member), 201);
    }
}
