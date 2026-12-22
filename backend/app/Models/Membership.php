<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Membership extends Model
{
    protected $guarded = [];

    protected $casts = ['start_date' => 'date:Y-m-d', 'end_date' => 'date:Y-m-d'];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function plan()
    {
        return $this->belongsTo(MembershipPlan::class, 'plan_id')->withTrashed();
    }

    public function freezes()
    {
        return $this->hasMany(MembershipFreeze::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Cập nhật trạng thái theo ngày (chạy mỗi khi có request liên quan):
     * - hết kỳ bảo lưu thì gói quay lại hoạt động
     * - gói quá ngày hết hạn thì chuyển sang expired
     * - gói đang chờ (queued) đến ngày bắt đầu thì chuyển sang active
     * - đăng ký chờ thanh toán quá 48 giờ thì tự hủy
     */
    public static function refreshStatuses(): void
    {
        $today = now()->toDateString();

        $ended = MembershipFreeze::where('status', 'active')->where('end_date', '<', $today)->get();
        foreach ($ended as $f) {
            $f->update(['status' => 'finished']);
            static::where('id', $f->membership_id)->where('status', 'frozen')->update(['status' => 'active']);
        }

        static::where('status', 'active')->where('end_date', '<', $today)->update(['status' => 'expired']);

        // UC06: đăng ký chờ thanh toán quá 48 giờ thì tự hủy
        static::where('status', 'pending')->where('created_at', '<', now()->subHours(48))->update(['status' => 'cancelled']);

        static::where('status', 'queued')->where('start_date', '<=', $today)->update(['status' => 'active']);
    }
}
