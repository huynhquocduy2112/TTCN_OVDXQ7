<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('specialty', 100)->nullable()->after('role'); // chuyên môn của HLV
        });

        Schema::create('bookings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('member_id')->constrained('members');
            $t->foreignId('membership_id')->constrained('memberships');
            $t->foreignId('trainer_id')->constrained('users');
            $t->dateTime('start_at');
            $t->dateTime('end_at');
            $t->string('status', 20)->default('booked'); // booked, cancelled
            // khóa chống trùng giờ của HLV: = "trainer_id|start_at" khi còn hiệu lực, NULL khi đã hủy
            $t->string('slot_key', 40)->nullable()->unique();
            $t->dateTime('cancelled_at')->nullable();
            $t->timestamps();
            $t->index(['member_id', 'start_at']);
            $t->index(['trainer_id', 'start_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn('specialty');
        });
    }
};
