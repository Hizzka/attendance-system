<?php

namespace App\Http\Controllers;

use App\Models\Leave;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Attendance;

class LeaveController extends Controller
{
    /**
     * Get all leave requests (optionally filtered by user or status).
     */
    public function index(Request $request)
    {
        $query = Leave::with(['user', 'approver']);

        // Filter by user
        if ($request->has('user_id') && $request->user_id) {
            $query->where('user_id', $request->user_id);
        }

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        $leaves = $query->orderBy('created_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'leaves' => $leaves
        ]);
    }

    /**
     * Store a new leave request.
     */
    public function store(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'leave_type' => 'required|in:sick,vacation,personal,emergency,maternity,paternity,other',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|min:10',
        ]);

        $leave = Leave::create([
            'user_id' => $request->user_id,
            'leave_type' => $request->leave_type,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'reason' => $request->reason,
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Leave request submitted successfully!',
            'leave' => $leave
        ], 201);
    }

    /**
     * Get a specific leave request.
     */
    public function show($id)
    {
        $leave = Leave::with(['user', 'approver'])->find($id);

        if (!$leave) {
            return response()->json([
                'success' => false,
                'message' => 'Leave request not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'leave' => $leave
        ]);
    }

    /**
     * Update leave request status (approve/decline).
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:approved,declined',
            'approved_by' => 'required|exists:users,id',
            'remarks' => 'nullable|string',
        ]);

        $leave = Leave::find($id);

        if (!$leave) {
            return response()->json([
                'success' => false,
                'message' => 'Leave request not found'
            ], 404);
        }

        if ($leave->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'This leave request has already been processed'
            ], 400);
        }

        $leave->update([
            'status' => $request->status,
            'approved_by' => $request->approved_by,
            'approved_at' => Carbon::now(),
            'remarks' => $request->remarks,
        ]);

        // If approved, create attendance records for leave dates
        if ($request->status === 'approved') {
            $this->createLeaveAttendanceRecords($leave);
        }

        return response()->json([
            'success' => true,
            'message' => "Leave request {$request->status} successfully!",
            'leave' => $leave->load(['user', 'approver'])
        ]);
    }

    /**
     * Create attendance records for approved leave dates.
     */
    private function createLeaveAttendanceRecords($leave)
    {
        $startDate = Carbon::parse($leave->start_date);
        $endDate = Carbon::parse($leave->end_date);

        // Loop through each day in the leave period
        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            // Skip weekends (optional - remove if you want to include weekends)
            if ($date->isWeekend()) {
                continue;
            }

            // Create or update attendance record for this date
            Attendance::updateOrCreate(
                [
                    'user_id' => $leave->user_id,
                    'date' => $date->format('Y-m-d')
                ],
                [
                    'leave_id' => $leave->id,
                    // Leave these as null to indicate it's a leave day
                    'time_in' => null,
                    'time_out' => null,
                ]
            );
        }
    }

    /**
     * Cancel a pending leave request.
     */
    public function cancel($id)
    {
        $leave = Leave::find($id);

        if (!$leave) {
            return response()->json([
                'success' => false,
                'message' => 'Leave request not found'
            ], 404);
        }

        if ($leave->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Only pending leave requests can be cancelled'
            ], 400);
        }

        $leave->delete();

        return response()->json([
            'success' => true,
            'message' => 'Leave request cancelled successfully'
        ]);
    }

    /**
     * Get leave statistics for a user.
     */
    public function statistics(Request $request)
    {
        $userId = $request->get('user_id');
        $year = $request->get('year', date('Y'));

        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'User ID is required'
            ], 400);
        }

        $stats = [
            'total' => Leave::where('user_id', $userId)
                ->whereYear('start_date', $year)
                ->sum('days_count'),
            'approved' => Leave::where('user_id', $userId)
                ->where('status', 'approved')
                ->whereYear('start_date', $year)
                ->sum('days_count'),
            'pending' => Leave::where('user_id', $userId)
                ->where('status', 'pending')
                ->whereYear('start_date', $year)
                ->sum('days_count'),
            'declined' => Leave::where('user_id', $userId)
                ->where('status', 'declined')
                ->whereYear('start_date', $year)
                ->sum('days_count'),
        ];

        return response()->json([
            'success' => true,
            'statistics' => $stats
        ]);
    }
}
