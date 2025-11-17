<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\AuthController;

// Authentication routes
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout']);
Route::get('/user', [AuthController::class, 'user']);

Route::get('/users', [UserController::class, 'index']);
Route::post('/users', [UserController::class, 'store']);
Route::get('/users/id/{id}', [UserController::class, 'getUserById']);
Route::put('/users/id/{id}', [UserController::class, 'updateProfile']);
Route::post('/users/{id}/change-password', [UserController::class, 'changePassword']);
Route::get('/users/{empNo}', [UserController::class, 'show']);
Route::put('/users/{empNo}', [UserController::class, 'update']);
Route::get('/employees/next-emp-no', [UserController::class, 'nextEmpNo']);

// Attendance routes
Route::get('/attendance/dashboard-stats', [AttendanceController::class, 'getDashboardStats']);
Route::get('/attendance/today-attendance', [AttendanceController::class, 'getTodayAttendance']);
Route::get('/attendance/today', [AttendanceController::class, 'getToday']);
Route::get('/attendance/history', [AttendanceController::class, 'getHistory']);
Route::get('/attendance/timesheet', [AttendanceController::class, 'getTimesheet']);
Route::get('/attendance/calendar', [AttendanceController::class, 'getCalendar']);
Route::get('/attendance/day', [AttendanceController::class, 'getDay']);
Route::post('/attendance/time-in', [AttendanceController::class, 'timeIn']);
Route::post('/attendance/time-out', [AttendanceController::class, 'timeOut']);

// Leave routes
Route::get('/leaves', [LeaveController::class, 'index']);
Route::post('/leaves', [LeaveController::class, 'store']);
Route::get('/leaves/{id}', [LeaveController::class, 'show']);
Route::put('/leaves/{id}/status', [LeaveController::class, 'updateStatus']);
Route::delete('/leaves/{id}', [LeaveController::class, 'cancel']);
Route::get('/leaves/statistics', [LeaveController::class, 'statistics']);
