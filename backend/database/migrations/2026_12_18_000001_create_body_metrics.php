<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('body_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->date('measured_at');
            $table->decimal('weight_kg', 5, 1);
            $table->decimal('height_cm', 5, 1);
            $table->decimal('bmi', 4, 1);            // BR09: tự tính = cân nặng / chiều cao(m)^2
            $table->decimal('body_fat', 4, 1)->nullable();
            $table->string('note')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['member_id', 'measured_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('body_metrics');
    }
};
