<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Mỗi ngày 00:05 tự cập nhật trạng thái gói tập (hết hạn, hết bảo lưu, gói xếp hàng bắt đầu)
Schedule::command('memberships:refresh')->dailyAt('00:05');
