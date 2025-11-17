<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';

$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);

// Simulate API request
$request = \Illuminate\Http\Request::create('/api/attendance/timesheet?user_id=1&range=month', 'GET');

$response = $kernel->handle($request);

echo "API Response Status: " . $response->getStatusCode() . "\n";
echo "API Response Body:\n";
echo json_encode(json_decode($response->getContent()), JSON_PRETTY_PRINT);

$kernel->terminate($request, $response);
