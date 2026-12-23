<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^0\d{9,10}$/', 'unique:users,phone'],
        ], [
            'name.required' => 'Vui lòng nhập họ tên',
            'phone.required' => 'Vui lòng nhập số điện thoại',
            'phone.regex' => 'Số điện thoại không hợp lệ (bắt đầu bằng số 0, 10-11 chữ số)',
            'phone.unique' => 'Số điện thoại này đã được đăng ký',
        ]);

        return DB::transaction(function () use ($data) {
            $user = User::create(['name' => $data['name'], 'phone' => $data['phone'], 'role' => 'member']);
            $member = Member::create([
                'user_id' => $user->id,
                'member_code' => (string) Str::uuid(),
                'qr_code' => 'GYM-' . Str::upper(Str::random(12)),
                'join_date' => now()->toDateString(),
            ]);
            $member->update(['member_code' => Member::codeFor($member->id)]);

            return response()->json([
                'token' => $user->createToken('app')->plainTextToken,
                'user' => $user,
                'member' => $member->fresh(),
            ], 201);
        });
    }

    // Hội viên đăng nhập bằng số điện thoại và mã OTP (OTP_REQUIRED=false thì chỉ cần số điện thoại).
    // Nhân viên (admin, lễ tân, PT) bắt buộc nhập thêm mật khẩu.
    public function login(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string'],
            'password' => ['nullable', 'string'],
            'otp' => ['nullable', 'string', 'max:10'],
        ], ['phone.required' => 'Vui lòng nhập số điện thoại']);

        $user = User::where('phone', $data['phone'])->first();
        if (! $user || $user->status !== 'active') {
            return response()->json(['message' => 'Số điện thoại chưa đăng ký hoặc tài khoản đã bị khóa'], 422);
        }

        if ($user->role !== 'member') {
            if (empty($data['password'])) {
                return response()->json(['message' => 'Tài khoản nhân viên cần nhập mật khẩu', 'needs_password' => true], 422);
            }
            if (! $user->password || ! Hash::check($data['password'], $user->password)) {
                return response()->json(['message' => 'Mật khẩu không đúng', 'needs_password' => true], 422);
            }
        } elseif (OtpController::required()) {
            // Hội viên: xác thực bằng mã OTP gửi về số điện thoại
            if (empty($data['otp'])) {
                return response()->json(array_merge(['needs_otp' => true], OtpController::issue($user->phone)), 422);
            }
            if ($err = OtpController::verify($user->phone, $data['otp'])) {
                return response()->json(['message' => $err, 'needs_otp' => true], 422);
            }
        }

        return response()->json([
            'token' => $user->createToken('app')->plainTextToken,
            'user' => $user,
            'member' => $user->member,
        ]);
    }

    public function me(Request $request)
    {
        Membership::refreshStatuses();
        $user = $request->user();
        $member = $user->member;

        return response()->json([
            'user' => $user,
            'member' => $member,
            'membership' => $member?->currentMembership(),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Đã đăng xuất']);
    }
}
