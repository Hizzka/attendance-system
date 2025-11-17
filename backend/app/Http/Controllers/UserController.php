<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
    /**
     * Get all users/employees.
     */
    public function index()
    {
        $users = User::all();
        return response()->json($users);
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'emp_no' => 'required|string|unique:users,emp_no',
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'role' => 'required|string',
            'department' => 'required|string',
            'position' => 'required|string',
            'date_hired' => 'required|date',
            'status' => 'required|string',
            'password' => 'required|string|min:6',
        ]);

        $validated['password'] = Hash::make($validated['password']);

        $user = User::create($validated);

        return response()->json(['user' => $user], 201);
    }

    /**
     * Get the next available emp_no for a new user.
     */
    public function nextEmpNo()
    {
        $lastUser = \DB::table('users')
            ->orderByDesc('id')
            ->first();

        if ($lastUser && $lastUser->emp_no && preg_match('/EMP(\d+)/', $lastUser->emp_no, $matches)) {
            $nextNum = intval($matches[1]) + 1;
        } else {
            $nextNum = 1;
        }
        $nextEmpNo = 'EMP' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
        return response()->json(['next_emp_no' => $nextEmpNo]);
    }

    /**
     * Get a specific user by emp_no.
     */
    public function show($empNo)
    {
        $user = User::where('emp_no', $empNo)->firstOrFail();
        return response()->json($user);
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, $empNo)
    {
        $user = User::where('emp_no', $empNo)->firstOrFail();

        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'role' => 'required|string',
            'department' => 'required|string',
            'position' => 'required|string',
            'date_hired' => 'required|date',
            'status' => 'required|string',
        ]);

        $user->update($validated);

        return response()->json($user);
    }

    /**
     * Get a specific user by ID.
     */
    public function getUserById($id)
    {
        $user = User::findOrFail($id);
        return response()->json($user);
    }

    /**
     * Update user profile by ID.
     */
    public function updateProfile(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
        ]);

        $user->update($validated);

        return response()->json($user);
    }

    /**
     * Change user password.
     */
    public function changePassword(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6',
        ]);

        // Verify current password
        if (!Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Current password is incorrect'
            ], 400);
        }

        // Update password
        $user->update([
            'password' => Hash::make($validated['new_password'])
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Password changed successfully'
        ]);
    }
}
