<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';

$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Get attendance records
$attendanceRecords = \App\Models\Attendance::with('leave')
    ->orderBy('date', 'desc')
    ->limit(5)
    ->get();

echo "Recent Attendance Records:\n";
echo str_repeat("=", 100) . "\n";
printf("%-5s %-10s %-15s %-10s %-10s %-10s %-20s\n", 
    "ID", "User ID", "Date", "Time In", "Time Out", "Leave ID", "Leave Type");
echo str_repeat("-", 100) . "\n";

foreach ($attendanceRecords as $record) {
    printf("%-5s %-10s %-15s %-10s %-10s %-10s %-20s\n",
        $record->id,
        $record->user_id,
        $record->date,
        $record->time_in ?? '-',
        $record->time_out ?? '-',
        $record->leave_id ?? '-',
        $record->leave ? $record->leave->leave_type : '-'
    );
}
