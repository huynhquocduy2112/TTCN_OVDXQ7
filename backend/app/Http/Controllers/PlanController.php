<?php

namespace App\Http\Controllers;

use App\Models\MembershipPlan;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'price' => ['required', 'integer', 'min:0'],
            'pt_sessions' => ['nullable', 'integer', 'min:0'],
            'allow_freeze' => ['nullable', 'boolean'],
            'max_freeze_days' => ['nullable', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function index(Request $request)
    {
        $q = MembershipPlan::query()->orderBy('duration_days');
        if (!($request->user()->isAdmin() && $request->boolean('all'))) {
            $q->where('is_active', true);
        }

        return $q->get();
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Chỉ admin được quản lý gói tập');

        return response()->json(MembershipPlan::create($request->validate($this->rules())), 201);
    }

    public function update(Request $request, MembershipPlan $plan)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Chỉ admin được quản lý gói tập');
        $plan->update($request->validate($this->rules()));

        return $plan;
    }

    public function destroy(Request $request, MembershipPlan $plan)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Chỉ admin được quản lý gói tập');
        $plan->delete(); // xóa mềm, giữ lịch sử

        return response()->json(['message' => 'Đã xóa gói tập']);
    }
}
