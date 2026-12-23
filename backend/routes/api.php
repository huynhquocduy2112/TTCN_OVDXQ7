<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CheckInController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MetricController;
use App\Http\Controllers\ClassController;
use App\Http\Controllers\OtpController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StatsController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/otp/request', [OtpController::class, 'request'])->middleware('throttle:5,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/plans', [PlanController::class, 'index']);
    Route::post('/plans', [PlanController::class, 'store']);
    Route::put('/plans/{plan}', [PlanController::class, 'update']);
    Route::delete('/plans/{plan}', [PlanController::class, 'destroy']);

    Route::get('/my/memberships', [MembershipController::class, 'mine']);
    Route::post('/memberships', [MembershipController::class, 'store']);
    Route::post('/memberships/{membership}/pay', [MembershipController::class, 'pay']);
    Route::post('/memberships/{membership}/freeze', [MembershipController::class, 'freeze']);
    Route::post('/memberships/{membership}/unfreeze', [MembershipController::class, 'unfreeze']);
    Route::post('/memberships/{membership}/cancel', [MembershipController::class, 'cancel']);

    Route::get('/members', [MemberController::class, 'index']);
    Route::get('/members/{member}/check-ins', [CheckInController::class, 'forMember']);
    Route::get('/my/check-ins', [CheckInController::class, 'mine']);
    Route::post('/check-ins', [CheckInController::class, 'store']);

    Route::get('/my/metrics', [MetricController::class, 'mine']);
    Route::get('/members/{member}/metrics', [MetricController::class, 'forMember']);
    Route::post('/members/{member}/metrics', [MetricController::class, 'store']);

    Route::get('/stats', [StatsController::class, 'index']);

    Route::get('/staff', [StaffController::class, 'index']);
    Route::post('/staff', [StaffController::class, 'store']);
    Route::put('/staff/{user}/status', [StaffController::class, 'setStatus']);
    Route::put('/staff/{user}/password', [StaffController::class, 'resetPassword']);
    Route::post('/bookings/{booking}/approve', [BookingController::class, 'approve']);
    Route::post('/bookings/{booking}/reject', [BookingController::class, 'reject']);
    Route::get('/trainer/availability', [BookingController::class, 'availability']);
    Route::put('/trainer/availability', [BookingController::class, 'saveAvailability']);
    Route::get('/trainer/bookings', [BookingController::class, 'trainerSchedule']);

    Route::get('/classes/sessions', [ClassController::class, 'sessions']);
    Route::post('/classes/sessions/{session}/register', [ClassController::class, 'register']);
    Route::post('/classes/sessions/{session}/cancel', [ClassController::class, 'cancelRegistration']);
    Route::get('/classes', [ClassController::class, 'index']);
    Route::post('/classes', [ClassController::class, 'store']);
    Route::put('/classes/{gymClass}', [ClassController::class, 'update']);
    Route::post('/classes/{gymClass}/sessions', [ClassController::class, 'addSession']);
    Route::delete('/classes/sessions/{session}', [ClassController::class, 'cancelSession']);
    Route::get('/trainers', [BookingController::class, 'trainers']);
    Route::get('/trainers/{trainer}/slots', [BookingController::class, 'slots']);
    Route::get('/my/notifications', [NotificationController::class, 'mine']);
    Route::get('/my/bookings', [BookingController::class, 'mine']);
    Route::post('/bookings', [BookingController::class, 'store']);
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel']);
});
