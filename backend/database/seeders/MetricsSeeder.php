<?php

namespace Database\Seeders;

use App\Models\BodyMetric;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Seeder;

// Dữ liệu minh họa: 7 lần đo hằng tháng cho hội viên mẫu HV0001 (không phải số liệu thật)
class MetricsSeeder extends Seeder
{
    public function run(): void
    {
        $member = Member::where('member_code', 'HV0001')->first();
        if (! $member || BodyMetric::where('member_id', $member->id)->exists()) {
            return;
        }
        $trainer = User::where('role', 'trainer')->orderBy('id')->first();
        $weights = [74.8, 74.2, 73.9, 73.1, 72.8, 72.1, 71.6];
        $fats = [20.5, 20.0, 19.4, 18.7, 18.2, 17.6, 17.0];
        foreach ($weights as $i => $w) {
            BodyMetric::create([
                'member_id' => $member->id,
                'measured_at' => now()->subMonths(6 - $i)->toDateString(),
                'weight_kg' => $w, 'height_cm' => 172, 'bmi' => BodyMetric::bmi($w, 172), 'body_fat' => $fats[$i],
                'note' => $i === 0 ? 'Đo đầu vào' : null,
                'recorded_by' => $trainer?->id,
            ]);
        }
    }
}
