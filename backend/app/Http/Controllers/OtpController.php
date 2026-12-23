<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Mã OTP đăng nhập cho hội viên.
// Bản đề tài KHÔNG gửi SMS thật: khi OTP_DEMO=true (mặc định) máy chủ trả mã trong phản hồi để trình diễn.
// Khi triển khai thật: đặt OTP_DEMO=false và nối thêm nhà cung cấp SMS tại phương thức deliver().
class OtpController extends Controller
{
    public const TTL_MINUTES = 5;
    public const MAX_ATTEMPTS = 5;

    public static function required(): bool
    {
        return filter_var(env('OTP_REQUIRED', true), FILTER_VALIDATE_BOOLEAN);
    }

    private static function demo(): bool
    {
        return filter_var(env('OTP_DEMO', true), FILTER_VALIDATE_BOOLEAN);
    }

    private static function deliver(string $phone, string $code): void
    {
        // Chưa tích hợp nhà cung cấp SMS. Ghi nhật ký để người phát triển xem khi chạy thử.
        logger()->info("OTP cho {$phone}: {$code}");
    }

    public static function issue(string $phone): array
    {
        DB::table('otp_codes')->where('phone', $phone)->whereNull('used_at')->update(['used_at' => now()]);
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        DB::table('otp_codes')->insert([
            'phone' => $phone,
            'code_hash' => hash('sha256', $phone . '|' . $code),
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        self::deliver($phone, $code);

        $out = ['message' => 'Đã gửi mã xác thực đến số điện thoại của bạn', 'expires_in' => self::TTL_MINUTES * 60];
        if (self::demo()) {
            $out['demo_code'] = $code; // chỉ dùng khi trình diễn
        }

        return $out;
    }

    // Kiểm tra mã: trả null nếu đúng, ngược lại trả thông báo lỗi
    public static function verify(string $phone, string $code): ?string
    {
        $row = DB::table('otp_codes')->where('phone', $phone)->whereNull('used_at')->orderByDesc('id')->first();
        if (! $row || now()->gt($row->expires_at)) {
            return 'Mã xác thực đã hết hạn, vui lòng gửi lại mã';
        }
        if ($row->attempts >= self::MAX_ATTEMPTS) {
            return 'Bạn đã nhập sai quá nhiều lần, vui lòng gửi lại mã';
        }
        if (! hash_equals($row->code_hash, hash('sha256', $phone . '|' . $code))) {
            DB::table('otp_codes')->where('id', $row->id)->increment('attempts');

            return 'Mã xác thực không đúng';
        }
        DB::table('otp_codes')->where('id', $row->id)->update(['used_at' => now()]);

        return null;
    }

    public function request(Request $request)
    {
        $data = $request->validate(['phone' => ['required', 'string']], ['phone.required' => 'Vui lòng nhập số điện thoại']);
        $user = User::where('phone', $data['phone'])->where('role', 'member')->where('status', 'active')->first();
        abort_unless($user, 422, 'Số điện thoại chưa đăng ký hoặc tài khoản đã bị khóa');

        return self::issue($data['phone']);
    }
}
