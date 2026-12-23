<?php

namespace Database\Seeders;

use App\Models\ClassSession;
use App\Models\GymClass;
use App\Models\User;
use Illuminate\Database\Seeder;

// Dữ liệu minh họa: vài lớp nhóm và các buổi học trong 10 ngày tới
class ClassesSeeder extends Seeder
{
    public function run(): void
    {
        if (GymClass::exists()) {
            return;
        }
        $pt = User::where('role', 'trainer')->orderBy('id')->pluck('id')->all();
        $defs = [
            ['Yoga buổi sáng', 'Yoga cơ bản, giãn cơ và hít thở', 12, 7],
            ['Zumba', 'Nhảy aerobic theo nhạc, đốt mỡ', 15, 18],
            ['HIIT 45 phút', 'Cường độ cao ngắn hạn, phù hợp người đã có nền tảng', 3, 19],
        ];
        foreach ($defs as $i => [$name, $desc, $cap, $hour]) {
            $c = GymClass::create(['name' => $name, 'description' => $desc, 'capacity' => $cap, 'trainer_id' => $pt[$i % max(count($pt), 1)] ?? null]);
            for ($d = 1; $d <= 10; $d += 2) {
                $start = now()->addDays($d)->setTime($hour, 0);
                ClassSession::create(['gym_class_id' => $c->id, 'start_at' => $start, 'end_at' => $start->copy()->addMinutes(45)]);
            }
        }
    }
}
