<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\User;
use App\Models\Leave;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    /**
     * Get dashboard statistics.
     */
    public function getDashboardStats(Request $request)
    {
        $today = Carbon::today();
        $now = Carbon::now();
        
        // Total employees (active only)
        $totalEmployees = User::where('status', 'Active')->count();
        
        // Get approved leaves for today (these take priority)
        $onLeaveToday = Leave::where('status', 'approved')
            ->where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->pluck('user_id')
            ->toArray();
        
        // Get today's attendance records (excluding those on leave)
        $todayAttendance = Attendance::where('date', $today)
            ->whereNotIn('user_id', $onLeaveToday)
            ->pluck('user_id')
            ->toArray();
        
        // Present today (clocked in and NOT on leave)
        $presentToday = count($todayAttendance);
        
        // On leave count
        $onLeaveCount = count($onLeaveToday);
        
        // Absent: Active employees who didn't clock in and are not on approved leave
        // Only count as absent if current time is past 7:00 PM
        $currentHour = $now->hour;
        $currentMinute = $now->minute;
        $isPast7PM = ($currentHour > 19) || ($currentHour == 19 && $currentMinute >= 0);
        
        if ($isPast7PM) {
            $absentCount = User::where('status', 'Active')
                ->whereNotIn('id', $todayAttendance)
                ->whereNotIn('id', $onLeaveToday)
                ->count();
        } else {
            $absentCount = 0; // Don't count as absent until 7 PM
        }
        
        return response()->json([
            'success' => true,
            'stats' => [
                'total_employees' => $totalEmployees,
                'present_today' => $presentToday,
                'on_leave' => $onLeaveCount,
                'absent' => $absentCount
            ]
        ]);
    }

    /**
     * Get today's attendance with user details.
     */
    public function getTodayAttendance(Request $request)
    {
        $today = Carbon::today();
        $now = Carbon::now();
        
        // Get users on approved leave today first
        $onLeaveUserIds = Leave::where('status', 'approved')
            ->where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->pluck('user_id')
            ->toArray();
        
        // Get attendance records (exclude those on leave)
        $attendanceRecords = Attendance::with(['user', 'leave'])
            ->where('date', $today)
            ->whereNotIn('user_id', $onLeaveUserIds)
            ->get();
        
        // Get leave records with user details
        $onLeave = Leave::with('user')
            ->where('status', 'approved')
            ->where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->get();
        
        // Get IDs of users who have clocked in today
        $clockedInUserIds = $attendanceRecords->pluck('user_id')->toArray();
        
        // Check if it's past 7 PM to show absent employees
        $isPast7PM = $now->hour >= 19;
        $absent = collect();
        
        if ($isPast7PM) {
            // Get all active employees who haven't clocked in and are not on leave
            $absentUsers = User::where('status', 'Active')
                ->whereNotIn('id', $clockedInUserIds)
                ->whereNotIn('id', $onLeaveUserIds)
                ->get();
            
            // Create pseudo-records for absent employees
            foreach ($absentUsers as $user) {
                $absent->push((object)[
                    'id' => null,
                    'user_id' => $user->id,
                    'date' => $today->format('Y-m-d'),
                    'time_in' => null,
                    'time_out' => null,
                    'leave' => null,
                    'is_absent' => true,
                    'user' => $user
                ]);
            }
        }
        
        return response()->json([
            'success' => true,
            'attendance' => $attendanceRecords,
            'on_leave' => $onLeave,
            'absent' => $absent
        ]);
    }

    /**
     * Get today's attendance status for a user.
     */
    public function getToday(Request $request)
    {
        $userId = $request->input('user_id');
        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'User ID is required'
            ], 400);
        }

        $today = Carbon::today();
        $attendance = Attendance::with('leave')
            ->where('user_id', $userId)
            ->where('date', $today)
            ->first();

        return response()->json([
            'success' => true,
            'attendance' => $attendance
        ]);
    }

    /**
     * Get attendance history for a user.
     */
    public function getHistory(Request $request)
    {
        $userId = $request->input('user_id');
        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'User ID is required'
            ], 400);
        }

        $user = User::find($userId);
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }

        // Get user's hire date
        $hireDate = Carbon::parse($user->date_hired);
        $today = Carbon::today();
        $now = Carbon::now();
        
        // Find the start of current week (Monday)
        $startOfWeek = $today->copy()->startOfWeek();
        
        // If hire date is after start of week, use hire date
        if ($hireDate->isAfter($startOfWeek)) {
            $startDate = $hireDate->copy();
        } else {
            $startDate = $startOfWeek;
        }
        
        // Get actual attendance records
        $attendanceRecords = Attendance::with('leave')
            ->where('user_id', $userId)
            ->whereBetween('date', [$startDate, $today])
            ->get()
            ->keyBy(function($item) {
                return Carbon::parse($item->date)->format('Y-m-d');
            });
        
        // Get approved leaves in this period
        $leaves = Leave::where('user_id', $userId)
            ->where('status', 'approved')
            ->where(function($query) use ($startDate, $today) {
                $query->whereBetween('start_date', [$startDate, $today])
                      ->orWhereBetween('end_date', [$startDate, $today])
                      ->orWhere(function($q) use ($startDate, $today) {
                          $q->where('start_date', '<=', $startDate)
                            ->where('end_date', '>=', $today);
                      });
            })
            ->get();
        
        // Create a collection for weekdays only
        $history = collect();
        $currentDate = $startDate->copy();
        $today = Carbon::today();
        
        while ($currentDate->lte($today)) {
            // Only process weekdays (Monday = 1, Friday = 5) and don't process future dates
            if ($currentDate->isWeekday() && $currentDate->lte($today)) {
                $dateStr = $currentDate->format('Y-m-d');
                
                // Check if there's an attendance record
                if (isset($attendanceRecords[$dateStr])) {
                    $history->push($attendanceRecords[$dateStr]);
                } else {
                    // Check if on leave
                    $onLeave = $leaves->first(function($leave) use ($currentDate) {
                        $leaveStart = Carbon::parse($leave->start_date);
                        $leaveEnd = Carbon::parse($leave->end_date);
                        return $currentDate->between($leaveStart, $leaveEnd);
                    });
                    
                    // Only mark as absent if past 7 PM on that day (or if it's a past day)
                    $isToday = $currentDate->isSameDay($today);
                    $isPast7PM = $now->hour >= 19;
                    $shouldShowAbsent = !$isToday || ($isToday && $isPast7PM);
                    
                    if ($onLeave) {
                        // Create a pseudo-record for leave
                        $history->push((object)[
                            'id' => null,
                            'user_id' => $userId,
                            'date' => $dateStr,
                            'time_in' => null,
                            'time_out' => null,
                            'leave' => $onLeave,
                            'is_leave' => true
                        ]);
                    } elseif ($shouldShowAbsent) {
                        // Create a pseudo-record for absent
                        $history->push((object)[
                            'id' => null,
                            'user_id' => $userId,
                            'date' => $dateStr,
                            'time_in' => null,
                            'time_out' => null,
                            'leave' => null,
                            'is_absent' => true
                        ]);
                    }
                }
            }
            
            $currentDate->addDay();
        }
        
        // Sort by date descending and limit to 10 (for historical viewing)
        $history = $history->sortByDesc('date')->take(10)->values();

        return response()->json([
            'success' => true,
            'attendance' => $history
        ]);
    }

    /**
     * Clock in the user.
     */
    public function timeIn(Request $request)
    {
        $userId = $request->input('user_id');
        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'User ID is required'
            ], 400);
        }

        $today = Carbon::today();
        $now = Carbon::now();

        // Check if already clocked in today
        $attendance = Attendance::where('user_id', $userId)
            ->where('date', $today)
            ->first();

        if ($attendance && $attendance->time_in) {
            return response()->json([
                'success' => false,
                'message' => 'You have already clocked in today.'
            ], 400);
        }

        // Create or update attendance record
        $attendance = Attendance::updateOrCreate(
            [
                'user_id' => $userId,
                'date' => $today
            ],
            [
                'time_in' => $now->format('H:i:s')
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Successfully clocked in!',
            'attendance' => $attendance
        ]);
    }

    /**
     * Clock out the user.
     */
    public function timeOut(Request $request)
    {
        $userId = $request->input('user_id');
        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'User ID is required'
            ], 400);
        }

        $today = Carbon::today();
        $now = Carbon::now();

        // Find today's attendance record
        $attendance = Attendance::where('user_id', $userId)
            ->where('date', $today)
            ->first();

        if (!$attendance || !$attendance->time_in) {
            return response()->json([
                'success' => false,
                'message' => 'You must clock in first.'
            ], 400);
        }

        // Allow multiple time outs - just update to latest time out
        $attendance->update([
            'time_out' => $now->format('H:i:s')
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Successfully clocked out!',
            'attendance' => $attendance
        ]);
    }

    /**
     * Get timesheet data with filtering.
     */
    public function getTimesheet(Request $request)
    {
        $now = Carbon::now();
        
        // Determine date range
        $range = $request->get('range', 'week');
        $today = Carbon::today();
        $startDate = null;
        $endDate = null;

        switch ($range) {
            case 'today':
                $startDate = $today;
                $endDate = $today;
                break;
            case 'week':
                $startDate = $today->copy()->startOfWeek();
                $endDate = $today->copy()->endOfWeek();
                break;
            case 'month':
                $startDate = $today->copy()->startOfMonth();
                $endDate = $today->copy()->endOfMonth();
                break;
            case 'custom':
                if ($request->has('start_date') && $request->has('end_date')) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                }
                break;
        }

        // Get user filter
        $userId = $request->get('user_id');
        
        if ($userId) {
            // Single user - include absent days
            $user = User::find($userId);
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }
            
            $attendance = $this->getTimesheetWithAbsent($userId, $startDate, $endDate, $now);
        } else {
            // All users - include absent records for all active employees
            $attendance = $this->getAllEmployeesTimesheet($startDate, $endDate, $now);
        }

        return response()->json([
            'success' => true,
            'attendance' => $attendance
        ]);
    }

    /**
     * Helper method to get timesheet for all employees including absent.
     */
    private function getAllEmployeesTimesheet($startDate, $endDate, $now)
    {
        $today = Carbon::today();
        
        // Get all active users
        $activeUsers = User::where('status', 'Active')->get();
        
        // Get all actual attendance records in range
        $attendanceRecords = Attendance::with(['user', 'leave'])
            ->whereBetween('date', [$startDate, $endDate])
            ->get()
            ->groupBy('user_id');
        
        // Get all approved leaves in this period
        $leaves = Leave::with('user')
            ->where('status', 'approved')
            ->where(function($query) use ($startDate, $endDate) {
                $query->whereBetween('start_date', [$startDate, $endDate])
                      ->orWhereBetween('end_date', [$startDate, $endDate])
                      ->orWhere(function($q) use ($startDate, $endDate) {
                          $q->where('start_date', '<=', $startDate)
                            ->where('end_date', '>=', $endDate);
                      });
            })
            ->get()
            ->groupBy('user_id');
        
        $allRecords = collect();
        
        // Process each active user
        foreach ($activeUsers as $user) {
            $userId = $user->id;
            $hireDate = Carbon::parse($user->date_hired);
            
            // Skip if hired after the date range
            if ($hireDate->gt($endDate)) {
                continue;
            }
            
            // Adjust start date if before hire date
            $userStartDate = $startDate->copy();
            if ($userStartDate->lt($hireDate)) {
                $userStartDate = $hireDate->copy();
            }
            
            // Get user's attendance records
            $userAttendance = $attendanceRecords->get($userId, collect())
                ->keyBy(function($item) {
                    return Carbon::parse($item->date)->format('Y-m-d');
                });
            
            // Get user's leaves
            $userLeaves = $leaves->get($userId, collect());
            
            // Process each weekday in range
            $currentDate = $userStartDate->copy();
            while ($currentDate->lte($endDate) && $currentDate->lte($today)) {
                if ($currentDate->isWeekday()) {
                    $dateStr = $currentDate->format('Y-m-d');
                    
                    // Check if there's an attendance record
                    if (isset($userAttendance[$dateStr])) {
                        $allRecords->push($userAttendance[$dateStr]);
                    } else {
                        // Check if on leave
                        $onLeave = $userLeaves->first(function($leave) use ($currentDate) {
                            $leaveStart = Carbon::parse($leave->start_date);
                            $leaveEnd = Carbon::parse($leave->end_date);
                            return $currentDate->between($leaveStart, $leaveEnd);
                        });
                        
                        // Only mark as absent if past 7 PM on that day (or if it's a past day)
                        $isToday = $currentDate->isSameDay($today);
                        $isPast7PM = $now->hour >= 19;
                        $shouldShowAbsent = !$isToday || ($isToday && $isPast7PM);
                        
                        if ($onLeave) {
                            // Create a pseudo-record for leave
                            $allRecords->push((object)[
                                'id' => null,
                                'user_id' => $userId,
                                'date' => $dateStr,
                                'time_in' => null,
                                'time_out' => null,
                                'leave' => $onLeave,
                                'is_leave' => true,
                                'user' => $user
                            ]);
                        } elseif ($shouldShowAbsent) {
                            // Create a pseudo-record for absent
                            $allRecords->push((object)[
                                'id' => null,
                                'user_id' => $userId,
                                'date' => $dateStr,
                                'time_in' => null,
                                'time_out' => null,
                                'leave' => null,
                                'is_absent' => true,
                                'user' => $user
                            ]);
                        }
                    }
                }
                
                $currentDate->addDay();
            }
        }
        
        // Sort by date descending, then by user name
        return $allRecords->sortBy([
            ['date', 'desc'],
            ['user.first_name', 'asc']
        ])->values();
    }

    /**
     * Helper method to get timesheet with absent days for a specific user.
     */
    private function getTimesheetWithAbsent($userId, $startDate, $endDate, $now)
    {
        $user = User::find($userId);
        $hireDate = Carbon::parse($user->date_hired);
        
        // Adjust start date if before hire date
        if ($startDate->lt($hireDate)) {
            $startDate = $hireDate->copy();
        }
        
        // Get actual attendance records
        $attendanceRecords = Attendance::with('leave')
            ->where('user_id', $userId)
            ->whereBetween('date', [$startDate, $endDate])
            ->get()
            ->keyBy(function($item) {
                return Carbon::parse($item->date)->format('Y-m-d');
            });
        
        // Get approved leaves in this period
        $leaves = Leave::where('user_id', $userId)
            ->where('status', 'approved')
            ->where(function($query) use ($startDate, $endDate) {
                $query->whereBetween('start_date', [$startDate, $endDate])
                      ->orWhereBetween('end_date', [$startDate, $endDate])
                      ->orWhere(function($q) use ($startDate, $endDate) {
                          $q->where('start_date', '<=', $startDate)
                            ->where('end_date', '>=', $endDate);
                      });
            })
            ->get();
        
        // Create a collection for weekdays only
        $timesheet = collect();
        $currentDate = $startDate->copy();
        $today = Carbon::today();
        
        while ($currentDate->lte($endDate)) {
            // Only process weekdays and don't process future dates
            if ($currentDate->isWeekday() && $currentDate->lte($today)) {
                $dateStr = $currentDate->format('Y-m-d');
                
                // Check if there's an attendance record
                if (isset($attendanceRecords[$dateStr])) {
                    $timesheet->push($attendanceRecords[$dateStr]);
                } else {
                    // Check if on leave
                    $onLeave = $leaves->first(function($leave) use ($currentDate) {
                        $leaveStart = Carbon::parse($leave->start_date);
                        $leaveEnd = Carbon::parse($leave->end_date);
                        return $currentDate->between($leaveStart, $leaveEnd);
                    });
                    
                    // Only mark as absent if past 7 PM on that day (or if it's a past day)
                    $isToday = $currentDate->isSameDay($today);
                    $isPast7PM = $now->hour >= 19;
                    $shouldShowAbsent = !$isToday || ($isToday && $isPast7PM);
                    
                    if ($onLeave) {
                        // Create a pseudo-record for leave
                        $timesheet->push((object)[
                            'id' => null,
                            'user_id' => $userId,
                            'date' => $dateStr,
                            'time_in' => null,
                            'time_out' => null,
                            'leave' => $onLeave,
                            'is_leave' => true,
                            'user' => $user
                        ]);
                    } elseif ($shouldShowAbsent) {
                        // Create a pseudo-record for absent
                        $timesheet->push((object)[
                            'id' => null,
                            'user_id' => $userId,
                            'date' => $dateStr,
                            'time_in' => null,
                            'time_out' => null,
                            'leave' => null,
                            'is_absent' => true,
                            'user' => $user
                        ]);
                    }
                }
            }
            
            $currentDate->addDay();
        }
        
        // Sort by date descending
        return $timesheet->sortByDesc('date')->values();
    }

    /**
     * Get calendar attendance data for a date range.
     */
    public function getCalendar(Request $request)
    {
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        if (!$startDate || !$endDate) {
            return response()->json([
                'success' => false,
                'message' => 'Start date and end date are required'
            ], 400);
        }

        $attendance = Attendance::with(['user', 'leave'])
            ->whereBetween('date', [
                Carbon::parse($startDate),
                Carbon::parse($endDate)
            ])
            ->orderBy('date', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'attendance' => $attendance
        ]);
    }

    /**
     * Get attendance for a specific day.
     */
    public function getDay(Request $request)
    {
        $date = $request->get('date');

        if (!$date) {
            return response()->json([
                'success' => false,
                'message' => 'Date is required'
            ], 400);
        }

        $attendance = Attendance::with(['user', 'leave'])
            ->where('date', Carbon::parse($date))
            ->orderBy('time_in', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'attendance' => $attendance
        ]);
    }
}
