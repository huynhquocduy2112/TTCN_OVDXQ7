<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->string('phone', 15)->unique();
            $t->string('email', 120)->nullable()->unique();
            $t->string('password')->nullable();
            $t->string('role', 20)->default('member'); // member, trainer, receptionist, admin
            $t->string('status', 20)->default('active');
            $t->timestamps();
        });

        Schema::create('members', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained('users');
            $t->string('member_code', 36)->unique();
            $t->string('qr_code', 64)->unique();
            $t->date('dob')->nullable();
            $t->string('gender', 10)->nullable();
            $t->date('join_date');
            $t->string('status', 20)->default('active');
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('membership_plans', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->unsignedSmallInteger('duration_days');
            $t->unsignedInteger('price');
            $t->unsignedSmallInteger('pt_sessions')->default(0);
            $t->boolean('allow_freeze')->default(true);
            $t->unsignedSmallInteger('max_freeze_days')->default(30);
            $t->text('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('memberships', function (Blueprint $t) {
            $t->id();
            $t->foreignId('member_id')->constrained('members');
            $t->foreignId('plan_id')->constrained('membership_plans');
            $t->date('start_date')->nullable();
            $t->date('end_date')->nullable();
            // pending, active, queued, frozen, expired, cancelled
            $t->string('status', 20)->default('pending');
            $t->unsignedSmallInteger('pt_sessions_left')->default(0);
            $t->unsignedSmallInteger('frozen_days_used')->default(0);
            $t->string('note')->nullable();
            $t->timestamps();
            $t->index(['member_id', 'status']);
            $t->index('end_date');
        });

        Schema::create('membership_freezes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('membership_id')->constrained('memberships');
            $t->date('start_date');
            $t->date('end_date');
            $t->unsignedSmallInteger('days');
            $t->string('reason')->nullable();
            $t->string('status', 20)->default('active'); // active, finished
            $t->timestamps();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('membership_id')->constrained('memberships');
            $t->unsignedInteger('amount');
            $t->string('method', 20);
            $t->dateTime('paid_at');
            $t->foreignId('received_by')->nullable()->constrained('users');
            $t->string('status', 20)->default('success');
            $t->string('note')->nullable();
            $t->timestamps();
            $t->index('paid_at');
        });

        Schema::create('check_ins', function (Blueprint $t) {
            $t->id();
            $t->foreignId('member_id')->constrained('members');
            $t->foreignId('membership_id')->nullable()->constrained('memberships');
            $t->dateTime('checked_at');
            $t->foreignId('checked_by')->nullable()->constrained('users');
            $t->string('result', 20); // success, rejected
            $t->string('reason', 100)->nullable();
            $t->timestamps();
            $t->index(['member_id', 'checked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('check_ins');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('membership_freezes');
        Schema::dropIfExists('memberships');
        Schema::dropIfExists('membership_plans');
        Schema::dropIfExists('members');
        Schema::dropIfExists('users');
    }
};
