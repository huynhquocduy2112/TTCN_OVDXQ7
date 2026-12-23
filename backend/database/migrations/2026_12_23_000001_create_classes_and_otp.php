<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lớp tập nhóm: thông tin chung của một lớp
        Schema::create('gym_classes', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->text('description')->nullable();
            $t->foreignId('trainer_id')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedSmallInteger('capacity'); // sĩ số tối đa của mỗi buổi
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        // Buổi học cụ thể của một lớp
        Schema::create('class_sessions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('gym_class_id')->constrained('gym_classes')->cascadeOnDelete();
            $t->dateTime('start_at');
            $t->dateTime('end_at');
            $t->string('status', 20)->default('scheduled'); // scheduled, cancelled
            $t->timestamps();
            $t->index('start_at');
        });

        // Hội viên đăng ký buổi học; mỗi hội viên chỉ có một dòng cho mỗi buổi
        Schema::create('class_registrations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('class_session_id')->constrained('class_sessions')->cascadeOnDelete();
            $t->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $t->string('status', 20)->default('registered'); // registered, cancelled
            $t->dateTime('cancelled_at')->nullable();
            $t->timestamps();
            $t->unique(['class_session_id', 'member_id']);
        });

        // Mã OTP đăng nhập của hội viên (chỉ lưu giá trị băm)
        Schema::create('otp_codes', function (Blueprint $t) {
            $t->id();
            $t->string('phone', 20)->index();
            $t->string('code_hash', 64);
            $t->dateTime('expires_at');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->dateTime('used_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('otp_codes');
        Schema::dropIfExists('class_registrations');
        Schema::dropIfExists('class_sessions');
        Schema::dropIfExists('gym_classes');
    }
};
