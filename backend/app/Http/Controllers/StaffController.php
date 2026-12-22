<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Quản lý tài khoản nhân viên: chỉ quản trị viên (admin) được thao tác
class StaffController extends Controller
{
    private const ROLES = ['receptionist', 'trainer'];

    private function admin(Request $request): void
    {
        abort_unless($request->user()->isAdmin(), 403, 'Chỉ quản trị viên được quản lý nhân viên');
    }

    public function index(Request $request)
    {
        $this->admin($request);

        return User::whereIn('role', ['admin', 'receptionist', 'trainer'])
            ->get(['id', 'name', 'phone', 'role', 'specialty', 'status'])
            ->sortBy(fn ($u) => array_search($u->role, ['admin', 'receptionist', 'trainer']) . $u->name)
            ->values();
    }

    public function store(Request $request)
    {
        $this->admin($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^0\d{9,10}$/', 'unique:users,phone'],
            'role' => ['required', Rule::in(self::ROLES)],
            'specialty' => ['nullable', 'string', 'max:100'],
            'password' => ['required', 'string', 'min:6', 'max:72'],
        ], [
            'name.required' => 'Vui lòng nhập họ tên',
            'phone.regex' => 'Số điện thoại không hợp lệ (bắt đầu bằng số 0, 10-11 chữ số)',
            'phone.unique' => 'Số điện thoại này đã có tài khoản',
            'role.in' => 'Vai trò không hợp lệ',
            'password.min' => 'Mật khẩu tối thiểu 6 ký tự',
            'password.required' => 'Vui lòng nhập mật khẩu',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'role' => $data['role'],
            'specialty' => $data['role'] === 'trainer' ? ($data['specialty'] ?? null) : null,
            'password' => $data['password'], // được băm tự động (cast hashed)
            'status' => 'active',
        ]);

        return response()->json($user->only(['id', 'name', 'phone', 'role', 'specialty', 'status']), 201);
    }

    // Khóa / mở khóa tài khoản
    public function setStatus(Request $request, User $user)
    {
        $this->admin($request);
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'locked'])]]);
        abort_if($user->role === 'member', 404);
        abort_if($user->id === $request->user()->id, 422, 'Bạn không thể tự khóa tài khoản của mình');

        $user->update(['status' => $data['status']]);
        if ($data['status'] === 'locked') {
            $user->tokens()->delete(); // đăng xuất ngay trên mọi thiết bị
        }

        return $user->only(['id', 'name', 'phone', 'role', 'specialty', 'status']);
    }

    public function resetPassword(Request $request, User $user)
    {
        $this->admin($request);
        $data = $request->validate(['password' => ['required', 'string', 'min:6', 'max:72']], ['password.min' => 'Mật khẩu tối thiểu 6 ký tự']);
        abort_if($user->role === 'member', 404);

        $user->update(['password' => $data['password']]);
        $user->tokens()->delete();

        return response()->json(['message' => 'Đã đặt lại mật khẩu']);
    }
}
