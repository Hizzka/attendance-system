<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';

$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Get leave by ID
$leave = \App\Models\Leave::find(1);

if ($leave) {
    $controller = new \App\Http\Controllers\LeaveController();
    $request = new \Illuminate\Http\Request();
    $request->merge(['status' => 'approved', 'approved_by' => 1, 'remarks' => 'Approved via script']);
    
    $response = $controller->updateStatus($request, 1);
    
    echo "Leave updated: " . json_encode($response->getData()) . "\n";
    
    // Check attendance records created
    $attendanceRecords = \App\Models\Attendance::where('leave_id', 1)->get();
    echo "Attendance records created: " . $attendanceRecords->count() . "\n";
    foreach ($attendanceRecords as $record) {
        echo "  - Date: {$record->date}, User ID: {$record->user_id}\n";
    }
} else {
    echo "Leave not found\n";
}
