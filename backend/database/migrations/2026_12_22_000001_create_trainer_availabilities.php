<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trainer_availabilities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('trainer_id')->constrained('users')->cascadeOnDelete();
            $t->unsignedTinyInteger('weekday'); // 1 = Thứ Hai ... 7 = Chủ nhật (theo ISO)
            $t->unsignedTinyInteger('hour');    // giờ bắt đầu của khung 60 phút
            $t->timestamps();
            $t->unique(['trainer_id', 'weekday', 'hour']);
        });

        // Để hệ thống chạy được ngay: các PT đã có sẵn nhận tất cả khung giờ, mỗi PT có thể tự chỉnh lại sau
        $now = now();
        $rows = [];
        foreach (DB::table('users')->where('role', 'trainer')->pluck('id') as $id) {
            for ($w = 1; $w <= 7; $w++) {
                foreach ([6, 7, 8, 9, 17, 18, 19, 20] as $h) {
                    $rows[] = ['trainer_id' => $id, 'weekday' => $w, 'hour' => $h, 'created_at' => $now, 'updated_at' => $now];
                }
            }
        }
        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('trainer_availabilities')->insert($chunk);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('trainer_availabilities');
    }
};
