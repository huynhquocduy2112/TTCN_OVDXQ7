<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BodyMetric extends Model
{
    protected $guarded = [];

    protected $casts = ['measured_at' => 'date:Y-m-d', 'weight_kg' => 'float', 'height_cm' => 'float', 'bmi' => 'float', 'body_fat' => 'float'];

    // BR09: BMI = kg / m^2, làm tròn 1 chữ số
    public static function bmi(float $kg, float $cm): float
    {
        $m = $cm / 100;

        return round($kg / ($m * $m), 1);
    }

    // Phân loại theo ngưỡng châu Á (bảng ở mục 2.3)
    public static function label(float $bmi): string
    {
        return $bmi < 18.5 ? 'Thiếu cân' : ($bmi < 23 ? 'Bình thường' : ($bmi < 25 ? 'Thừa cân' : 'Béo phì'));
    }
}
